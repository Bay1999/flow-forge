<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WorkflowRequest;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

class WorkflowController extends Controller
{
    protected $workflowService;
    public function __construct(WorkflowService $workflowService)
    {
        $this->workflowService = $workflowService;
    }

    public function store(WorkflowRequest $request) {
        $validatedData = $request->validated();

        $workflow = $this->workflowService->createWorkflow($validatedData);

        $data = Arr::except($workflow, ['code']);

        return response()->json($data, $workflow['code']);
    }

    public function update(WorkflowRequest $request, $id) {
        $validatedData = $request->validated();

        $workflow = $this->workflowService->updateWorkflow($validatedData, $id);

        $data = Arr::except($workflow, ['code']);

        return response()->json($data, $workflow['code']);
    }

    public function show($id) {
        $workflow = $this->workflowService->getWorkflowById($id);
        
        $data = Arr::except($workflow, ['code']);

        return response()->json($data, $workflow['code']);
    }

    public function destroy($id) {
        $workflow = $this->workflowService->deleteWorkflowById($id);

        $data = Arr::except($workflow, ['code']);

        return response()->json($data, $workflow['code']);
    }

    public function runWorkflow($id) {
        $workflow = $this->workflowService->runWorkflowById($id);

        $data = Arr::except($workflow, ['code']);

        return response()->json($data, $workflow['code']);
    }
}
