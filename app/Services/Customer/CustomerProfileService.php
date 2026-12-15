<?php

namespace App\Services\Customer;

use App\Models\CustomerProfile;
use App\Models\Tenant;
use App\Models\User;

class CustomerProfileService
{
    public function resolveForUser(Tenant $tenant, User $user): CustomerProfile
    {
        return CustomerProfile::withoutGlobalScope('tenant')->firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
            ],
            [
                'full_name' => $user->name,
            ]
        );
    }
}

