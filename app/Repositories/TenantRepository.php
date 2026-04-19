<?php

namespace App\Repositories;

use App\Models\Tenant;

class TenantRepository {
    public function create(array $data)
    {
        return Tenant::create([
            'name'    => $data['tenant_name'],
            'address' => $data['tenant_address'],
            'phone'   => $data['tenant_phone'],
            'email'   => $data['tenant_email'],
        ]);
    }

    public function update(array $data, $id)
    {
        return Tenant::where('id', $id)->update([
            'name'    => $data['tenant_name'],
            'address' => $data['tenant_address'],
            'phone'   => $data['tenant_phone'],
            'email'   => $data['tenant_email'],
        ]);
    }

    public function tenantDetail($id) {
        return Tenant::find($id);
    }
}