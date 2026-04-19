<?php

namespace App\Jobs;

use App\Models\Workflow;
use App\Models\WorkflowLog;
use App\Models\WorkflowLogs;
use App\Models\WorkflowRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessWorkflowNode implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $tries = 10;
    
    protected $runId;
    protected $nodeId;

    /**
     * Create a new job instance.
     */
    public function __construct($runId, $nodeId)
    {
        $this->runId = $runId;
        $this->nodeId = $nodeId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info("Processing Node: {$this->nodeId} for Run ID: {$this->runId}");

        $run = WorkflowRun::findOrFail($this->runId);
        
        if ($run->status === 'pending') {
            $run->update(['status' => 'running', 'started_at' => now()]);
        }

        $version = Workflow::find($run->workflow_id);
            
        $definition = $version->definition;

        $currentStep = collect($definition['steps'])->firstWhere('id', $this->nodeId);

        if (!$currentStep) {
            Log::error("Node {$this->nodeId} not found in JSON definition.");
            return;
        }

        try {
            $output = null;
            $delayInSeconds = 0;
            $shouldContinue = true;
            
            if ($currentStep['type'] === 'http_call') {
                $parsedConfig = $this->parseVariables($currentStep['config'], $run->context_data);
                $output = $this->executeHttpCall($parsedConfig);
            } 
            elseif ($currentStep['type'] === 'delay_wait') {
                $parsedConfig = $this->parseVariables($currentStep['config'], $run->context_data);
                $delayInSeconds = $this->calculateDelay($parsedConfig);
                $output = ["message" => "Berhasil mengatur jeda selama {$delayInSeconds} detik."];
            }
            elseif ($currentStep['type'] === 'conditional_branch') {
                $isTrue = $this->evaluateCondition($currentStep['config'], $run->context_data);
                
                $output = [
                    "result" => $isTrue, 
                    "message" => $isTrue ? "Condition Met (Continue)" : "Condition Failed (Stop)"
                ];
                
                $shouldContinue = $isTrue; 
            }

            $this->logResult($run, 'success', $output);
            
            if ($shouldContinue) {
                $this->dispatchNextNodes($definition, $run->id, $delayInSeconds);
            } else {
                Log::info("Branch [{$this->nodeId}] evaluated to FALSE. This path is stopped.");
            }

        } catch (\Exception $e) {
            $maxRetries = $currentStep['config']['max_retries'] ?? 0;
            $baseDelay = $currentStep['config']['retry_delay'] ?? 2;
            
            $currentAttempt = $this->attempts(); 

            if ($currentAttempt <= $maxRetries) {
                $delaySeconds = $baseDelay * pow(2, $currentAttempt - 1);

                Log::warning("Node [{$this->nodeId}] Failed: {$e->getMessage()}. Retrying (Attempt {$currentAttempt} of {$maxRetries}) in {$delaySeconds} seconds...");
                
                $this->release($delaySeconds);
                return;
            }

            $this->logResult($run, 'failed', null, $e->getMessage());
            
            $run->update(['status' => 'failed', 'completed_at' => now()]);
            Log::error("Workflow Run {$run->id} PERMANENTLY FAILED at Node {$this->nodeId}: " . $e->getMessage());
        }
    }

    /**
     * HTTP Call Execution Engine
     */
    private function executeHttpCall($config)
    {
        Log::info("Executing HTTP Call to: " . $config['url']);

        $method = strtolower($config['method'] ?? 'get');
        $url = $config['url'];
        $headers = $config['headers'] ?? [];
        $body = $config['body'] ?? [];

        // Use Laravel HTTP Client
        $response = Http::withHeaders($headers)->$method($url, $body);

        if ($response->failed()) {
            throw new \Exception("HTTP request failed with status: " . $response->status());
        }

        return $response->json(); // Return API response as PHP array
    }

    private function logResult(WorkflowRun $run, $status, $output, $errorMessage = null)
    {
        // 1. Save execution log
        WorkflowLog::create([
            'workflow_run_id' => $run->id,
            'node_id' => $this->nodeId,
            'status' => $status,
            'output_data' => $output,
            'error_message' => $errorMessage
        ]);

        $context = $run->context_data ?? [];
        $context[$this->nodeId] = $output; 
        
        $run->update(['context_data' => $context]);
    }

    private function dispatchNextNodes($definition, $runId, $delayInSeconds = 0)
    {
        $nextEdges = collect($definition['edges'])->where('from', $this->nodeId);

        if ($nextEdges->isEmpty()) {
            Log::info("Workflow Run {$runId} COMPLETED successfully.");
            WorkflowRun::where('id', $runId)->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);
            return;
        }

        foreach ($nextEdges as $edge) {
            $nextNodeId = $edge['to'];
            
            if ($delayInSeconds > 0) {
                Log::info("Triggering step [{$nextNodeId}] BUT delayed for {$delayInSeconds} seconds.");
                // Use ->delay() to delay execution
                self::dispatch($runId, $nextNodeId)->delay(now()->addSeconds($delayInSeconds));
            } else {
                Log::info("Triggering next step: {$nextNodeId}");
                self::dispatch($runId, $nextNodeId);
            }
        }
    }

    private function calculateDelay($config)
    {
        $duration = (int) $config['duration'];
        $unit = $config['unit'];

        return match($unit) {
            'minutes' => $duration * 60,
            'hours'   => $duration * 3600,
            'days'    => $duration * 86400,
            'weeks'   => $duration * 604800,
            default   => $duration // Fallback (just in case there will be seconds unit later)
        };
    }

    private function evaluateCondition($config, $contextData)
    {
        $actualValue = data_get($contextData, $config['variable']);
        $expectedValue = $config['value'];

        Log::info("Evaluating Condition: Comparing '{$actualValue}' {$config['operator']} '{$expectedValue}'");

        return match ($config['operator']) {
            '==' => $actualValue == $expectedValue,
            '!=' => $actualValue != $expectedValue,
            '>'  => $actualValue > $expectedValue,
            '<'  => $actualValue < $expectedValue,
            '>=' => $actualValue >= $expectedValue,
            '<=' => $actualValue <= $expectedValue,
            'contains' => is_string($actualValue) && str_contains($actualValue, (string) $expectedValue),
            default => false,
        };
    }

    private function parseVariables($config, $contextData)
    {
        $configString = json_encode($config);

        $parsedString = preg_replace_callback('/\{\{\s*([\w\.]+)\s*\}\}/', function ($matches) use ($contextData) {
            $variablePath = $matches[1];
            
            $value = data_get($contextData, $variablePath);
            
            return is_array($value) ? json_encode($value) : (string) $value;
        }, $configString);

        return json_decode($parsedString, true);
    }
}
