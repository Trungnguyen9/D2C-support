<?php

namespace Tests\Feature\Platform;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformTenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_suspend_and_activate_tenant_with_audit_log(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $tenant = Tenant::create([
            'name' => 'Test Store',
            'slug' => 'test-store',
            'contact_email' => 'test@store.vn',
            'status' => 'active',
        ]);

        $this->actingAs($superAdmin)
            ->patch("/platform/tenants/{$tenant->id}/status", ['status' => 'suspended'])
            ->assertRedirect();

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'user_id' => $superAdmin->id,
            'action' => 'tenant.status_updated',
        ]);

        $this->actingAs($superAdmin)
            ->patch("/platform/tenants/{$tenant->id}/status", ['status' => 'active'])
            ->assertRedirect();

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'status' => 'active']);
    }
}

