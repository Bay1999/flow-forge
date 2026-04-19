<?php

namespace App\Services;

use App\Repositories\WorkflowRepository;
use App\Exceptions\ApiException;
use App\Jobs\ProcessWorkflowNode;
use App\Models\WorkflowRun;
use App\Repositories\WorkflowVersionRepository;
use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WorkflowService
{
    protected $workflowRepo;
    protected $workflowVersionRepo;
    protected const ALLOWED_TYPES = ['http_call', 'script_execution', 'delay_wait', 'conditional_branch'];

    public function __construct(WorkflowRepository $workflowRepo)
    {
        $this->workflowRepo = $workflowRepo;
    }

    public function createWorkflow(array $data) {
        DB::beginTransaction();
        try {
            $definition = $data['definition'];

            $this->validateStructure($definition);

            $this->isDAG($definition);

            $dataStore = Arr::only($data, ['name', 'description', 'definition']);

            $dataStore['version_number'] = 1;
            $user = Auth::guard('api')->user();
            $dataStore['tenant_id'] = $user->tenant_id;
            $workflow = $this->workflowRepo->create($dataStore);

            DB::commit();

            return [
                'status'  => true,
                'message' => 'Workflow created successfully.',
                'code'    => 201,
                'data'    => $workflow
            ];

        } catch (ApiException $e) {
            DB::rollBack();
            return [
                'status'  => false,
                'message' => $e->getMessage(),
                'code'    => $e->getCode() ?: 400,
                'data'    => []
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Workflow Error: " . $e->getMessage() ." On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'System error.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }
    
    public function updateWorkflow(array $data, $id) {
        DB::beginTransaction();
        try {
            $definition = $data['definition'];

            $this->validateStructure($definition);

            $this->isDAG($definition);

            $currentWorkflow = $this->workflowRepo->find($id);
            if (!$currentWorkflow) {
                throw new ApiException("Workflow not found.", 404);
            }
            $dataCurrent = [
                'workflow_id' => $currentWorkflow->id,
                'version_number' => $currentWorkflow->version_number,
                'tenant_id' => $currentWorkflow->tenant_id,
                'name' => $currentWorkflow->name,
                'description' => $currentWorkflow->description,
                'definition' => $currentWorkflow->definition
            ];
            $history = $this->workflowRepo->createHistory($dataCurrent);

            $dataStore = Arr::only($data, ['name', 'description', 'definition']);

            $dataStore['version_number'] = $this->workflowRepo->getLatestVersion($id) + 1;
            $workflow = $this->workflowRepo->update($dataStore, $id);

            DB::commit();

            return [
                'status'  => true,
                'message' => 'Workflow updated successfully.',
                'code'    => 201,
                'data'    => $workflow
            ];

        } catch (ApiException $e) {
            DB::rollBack();
            return [
                'status'  => false,
                'message' => $e->getMessage(),
                'code'    => $e->getCode() ?: 400,
                'data'    => []
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Workflow Error: " . $e->getMessage() ." On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'System error.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }

    public function getWorkflowById($id) {
        try {
            $workflow = $this->workflowRepo->find($id);
            if (!$workflow) {
                throw new ApiException("Workflow not found.", 404);
            }
            
            return [
                'status'  => true,
                'message' => 'Workflow retrived successfully.',
                'code'    => 200,
                'data'    => $workflow
            ];
        } catch (ApiException $e) {
            DB::rollBack();
            return [
                'status'  => false,
                'message' => $e->getMessage(),
                'code'    => $e->getCode() ?: 400,
                'data'    => []
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Workflow Error: " . $e->getMessage() ." On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'System error.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }

    public function deleteWorkflowById($id) {
        DB::beginTransaction();
        try {
            $workflow = $this->workflowRepo->find($id);
            if (!$workflow) {
                throw new ApiException("Workflow not found.", 404);
            }
            $this->workflowRepo->delete($workflow);
            
            DB::commit();

            return [
                'status'  => true,
                'message' => 'Workflow deleted successfully.',
                'code'    => 201,
                'data'    => []
            ];
        } catch (ApiException $e) {
            DB::rollBack();
            return [
                'status'  => false,
                'message' => $e->getMessage(),
                'code'    => $e->getCode() ?: 400,
                'data'    => []
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Workflow Error: " . $e->getMessage() ." On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'System error.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }
    
    private function validateStructure(array $definition)
    {
        $stepId = [];
        foreach ($definition['steps'] as $step) {
            if (!in_array($step['type'], self::ALLOWED_TYPES)) {
                throw new ApiException("Invalid task type: " . $step['type'], 422);
            }
            if(in_array($step['id'], $stepId)) {
                throw new ApiException("Duplicate step id: " . $step['id'], 422);
            }
            $stepId[] = $step['id'];
        }
    }
    private function isDAG(array $definition)
    {
        $adjList = [];
        $states = [];

        foreach ($definition['steps'] as $step) {
            $adjList[$step['id']] = [];
            $states[$step['id']] = 0;
        }

        foreach ($definition['edges'] as $edge) {
            $adjList[$edge['from']][] = $edge['to'];
        }

        foreach (array_keys($states) as $node) {
            if ($states[$node] === 0) {
                $this->hasCycle($node, $adjList, $states);
            }
        }
    }
    private function hasCycle($node, $adjList, &$states)
    {
        $states[$node] = 1;

        foreach ($adjList[$node] as $neighbor) {
            if ($states[$neighbor] === 1) {
                throw new ApiException("Circular dependency detected.", 422);
            }
            
            if ($states[$neighbor] === 0) {
                $this->hasCycle($neighbor, $adjList, $states);
            }
        }

        $states[$node] = 2;
    }

    public function runWorkflowById($id){
        try {
            $version = $this->workflowRepo->find($id);

            if (!$version) {
                throw new ApiException("Workflow not found.", 404);
            }

            $definition = $version->definition;
            $firstNodeId = $definition['steps'][0]['id'];

            $run = WorkflowRun::create([
                'workflow_id' => $id,
                'version_number' => $version->version_number,
                'status' => 'pending',
            ]);

            ProcessWorkflowNode::dispatch($run->id, $firstNodeId);
            
            return [
                'status' => true,
                'message' => 'Workflow successfully added to the execution queue.',
                'code' => 202,
                'data' => [
                    'run_id' => $run->id,
                    'starting_node' => $firstNodeId
                ]
            ];
        } catch (ApiException $e) {
            DB::rollBack();
            return [
                'status'  => false,
                'message' => $e->getMessage(),
                'code'    => $e->getCode() ?: 400,
                'data'    => []
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Workflow Error: " . $e->getMessage() ." On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'System error.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }
}