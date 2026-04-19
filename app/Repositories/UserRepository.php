<?php

namespace App\Repositories;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserRepository {
    public function create(array $data)
    {
        return User::create([
            'tenant_id' => $data['tenant_id'],
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => $data['password'],
            'role'      => $data['role'],
        ]);
    }

    public function update(array $data, $id)
    {
        return User::where('id', $id)->update([
            'tenant_id' => $data['tenant_id'],
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => $data['password'],
            'role'      => $data['role'],
        ]);
    }

    public function tenantDetail($id) {
        return User::find($id);
    }
}