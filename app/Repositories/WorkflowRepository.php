<?php

namespace App\Repositories;
use App\Models\Workflow;
use App\Models\WorkflowVersionHistory;

class WorkflowRepository {

    public function create(array $data)
    {
        return Workflow::create([
            'name'    => $data['name'],
            'version_number'   => $data['version_number'],
            'tenant_id' => $data['tenant_id'],
            'description'   => $data['description'],
            'definition'   => $data['definition'],
        ]);
    }

    public function update(array $data, $id) 
    {
        return Workflow::where('id', $id)->update([
            'name'    => $data['name'],
            'description'   => $data['description'],
            'definition'   => $data['definition'],
            'version_number'   => $data['version_number'],
        ]);
    }

    public function createHistory(array $data){
        return WorkflowVersionHistory::create([
            'workflow_id'    => $data['workflow_id'],
            'version_number'   => $data['version_number'],
            'tenant_id' => $data['tenant_id'],
            'name'    => $data['name'],
            'description'   => $data['description'],
            'definition'   => $data['definition'],
        ]);
    }

    public function delete($workflow) {
        return $workflow->delete();
    }

    public function find($id) {
        return Workflow::find($id);
    }

    public function findAll() {
        return Workflow::all();
    }

    public function getLatestVersion($id){
        return WorkflowVersionHistory::where('workflow_id', $id)->orderBy('version_number', 'desc')->first()->version_number ?? 0;
    }
}