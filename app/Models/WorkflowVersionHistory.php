<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class WorkflowVersionHistory extends Model
{
    use HasUlids;
    protected $table = "workflow_version_histories";

    protected $primaryKey = 'id';

    protected $fillable = [
        "workflow_id",
        "name",
        "version_number",
        "tenant_id",
        "description",
        "definition",
    ];

    protected $casts = [
        'definition' => 'array',
    ];

    public function workflow(){
        return $this->belongsTo(Workflow::class, "workflow_id", "workflow_id");
    }

    public function user(){
        return $this->belongsTo(User::class, "user_id", "id");
    }
}
