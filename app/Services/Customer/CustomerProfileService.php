<?php

namespace App\Services\Customer;

use App\Models\CustomerProfile;
use App\Models\Tenant;
use App\Models\CustomerAccount;

class CustomerProfileService
{
    public function resolveForAccount(Tenant $tenant, CustomerAccount $account): CustomerProfile
    {
        if ((int) $account->tenant_id !== (int) $tenant->id) {
            abort(403, 'Customer account does not belong to this shop.');
        }

        return CustomerProfile::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'customer_account_id' => $account->id],
            ['full_name' => $account->name]
        );
    }
}

