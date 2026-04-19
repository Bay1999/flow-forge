<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasUlids;

    protected $table = "tenants";

    protected $primaryKey = "id";

    protected $fillable = [
        "name",
        "address",
        "phone",
        "email",
        "is_active",
    ];

    public function users(){
        return $this->hasMany(User::class, "tenant_id", "id");
    }

    public function workflows(){
        return $this->hasMany(Workflow::class, "tenant_id", "id");
    }
}
