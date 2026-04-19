<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workflow extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = "workflows";

    protected $primaryKey = "id";

    protected $fillable = [
        "id",
        "name",
        "version_number",
        "tenant_id",
        "description",
        "definition"
    ];

    protected $casts = [
        'definition' => 'array',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope);
    }

    public function tenant(){
        return $this->belongsTo(Tenant::class, "tenant_id", "id");
    }

    public function versions(){
        return $this->hasMany(WorkflowVersion::class, "workflow_id", "id");
    }

    public function versionHistories(){
        return $this->hasMany(WorkflowVersionHistory::class, "workflow_id", "id");
    }
}
