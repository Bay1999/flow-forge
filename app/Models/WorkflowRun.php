<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class WorkflowRun extends Model
{
    use HasUlids;
    protected $table = "workflow_runs";

    protected $primaryKey = "id";

    protected $fillable = [
        "workflow_id",
        "version_number",
        "status",
        "context_data",
        "started_at",
        "completed_at",
    ];

    protected $casts = [
        'context_data' => 'array', 
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function workflow() {
        return $this->belongsTo(Workflow::class, "workflow_id", "id")->where("version_number", $this->version_number);
    }

    public function logs() {
        return $this->hasMany(WorkflowLog::class, "workflow_run_id", "id");
    }
}
