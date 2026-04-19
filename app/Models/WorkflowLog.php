<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class WorkflowLogs extends Model
{
    use HasUlids;

    protected $table = "workflow_logs";

    protected $primaryKey = "id";

    protected $fillable = [
        "workflow_run_id",
        "node_id",
        "status",
        "error_message",
        "output_data",
    ];

    public function workflow(){
        return $this->belongsTo(Workflow::class, "workflow_id", "id");
    }

    public function run(){
        return $this->belongsTo(WorkflowRun::class, "workflow_run_id", "id");
    }
}
