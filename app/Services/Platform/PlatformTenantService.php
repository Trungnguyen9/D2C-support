<?php

namespace App\Services\Platform;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PlatformTenantService
{
    public function updateStatus(Tenant $tenant, string $status, User $actor, ?string $ipAddress = null): Tenant
    {
        return DB::transaction(function () use ($tenant, $status, $actor, $ipAddress): Tenant {
            $oldStatus = $tenant->status;
            $tenant->update(['status' => $status]);

            AuditLog::create([
                'tenant_id' => $tenant->id,
                'user_id' => $actor->id,
                'action' => 'tenant.status_updated',
                'target_type' => Tenant::class,
                'target_id' => $tenant->id,
                'context_json' => [
                    'old_status' => $oldStatus,
                    'new_status' => $status,
                ],
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);

            return $tenant;
        });
    }
}

