<?php

namespace Tests\Feature\Auth;

use App\Models\AiConfiguration;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class OnboardingAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_registration_creates_tenant_admin_and_ai_config(): void
    {
        $response = $this->post('/register-business', [
            'owner_name' => 'Nguyen Van A',
            'email' => 'owner@lumiere.vn',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'business_name' => 'Lumiere Skincare',
            'slug' => 'lumiere-skincare',
            'contact_email' => 'support@lumiere.vn',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticated();

        $tenant = Tenant::where('slug', 'lumiere-skincare')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('active', $tenant->status);

        $user = User::where('email', 'owner@lumiere.vn')->first();
        $this->assertDatabaseHas('tenant_user_memberships', [
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('ai_configurations', [
            'tenant_id' => $tenant->id,
            'is_enabled' => true,
        ]);
    }

    public function test_support_staff_cannot_access_tenant_admin_only_routes(): void
    {
        $tenant = Tenant::create([
            'name' => 'Brand A',
            'slug' => 'brand-a',
            'contact_email' => 'a@example.com',
            'status' => 'active',
        ]);

        $staff = User::factory()->create();
        TenantMembership::create([
            'tenant_id' => $tenant->id,
            'user_id' => $staff->id,
            'role' => 'support_staff',
            'is_active' => true,
        ]);

        $this->actingAs($staff)->get('/workspace/staff')->assertStatus(403);
        $this->actingAs($staff)->get('/workspace/ai-settings')->assertStatus(403);
    }

    public function test_non_super_admin_cannot_access_platform_routes(): void
    {
        $user = User::factory()->create(['is_super_admin' => false]);
        $this->actingAs($user)->get('/platform/dashboard')->assertStatus(403);

        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($superAdmin)->get('/platform/dashboard')->assertOk();
    }

    public function test_tenant_admin_can_create_only_shop_owned_support_staff(): void
    {
        $tenant = Tenant::create([
            'name' => 'Brand A',
            'slug' => 'brand-a',
            'contact_email' => 'a@example.com',
            'status' => 'active',
        ]);
        $admin = User::factory()->create();
        TenantMembership::create([
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/workspace/staff', [
            'name' => 'Shop A Staff',
            'email' => 'staff-a@example.com',
            'password' => 'Password123!',
            'role' => 'tenant_admin',
        ])->assertSessionHasNoErrors();

        $staff = User::where('email', 'staff-a@example.com')->firstOrFail();
        $this->assertDatabaseHas('tenant_user_memberships', [
            'tenant_id' => $tenant->id,
            'user_id' => $staff->id,
            'role' => 'support_staff',
            'is_active' => true,
        ]);
        $this->assertSame(1, $staff->membership()->count());
    }

    public function test_tenant_admin_cannot_toggle_membership_from_another_shop(): void
    {
        $tenantA = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Brand B', 'slug' => 'brand-b', 'contact_email' => 'b@example.com', 'status' => 'active']);
        $admin = User::factory()->create();
        $foreignStaff = User::factory()->create();

        TenantMembership::create(['tenant_id' => $tenantA->id, 'user_id' => $admin->id, 'role' => 'tenant_admin', 'is_active' => true]);
        $foreignMembership = TenantMembership::create(['tenant_id' => $tenantB->id, 'user_id' => $foreignStaff->id, 'role' => 'support_staff', 'is_active' => true]);

        $this->actingAs($admin)
            ->patch("/workspace/staff/{$foreignMembership->id}/toggle")
            ->assertNotFound();

        $this->assertDatabaseHas('tenant_user_memberships', ['id' => $foreignMembership->id, 'is_active' => true]);
    }

    public function test_user_cannot_have_memberships_in_more_than_one_shop(): void
    {
        $tenantA = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Brand B', 'slug' => 'brand-b', 'contact_email' => 'b@example.com', 'status' => 'active']);
        $staff = User::factory()->create();

        TenantMembership::create(['tenant_id' => $tenantA->id, 'user_id' => $staff->id, 'role' => 'support_staff', 'is_active' => true]);

        $this->expectException(QueryException::class);
        TenantMembership::create(['tenant_id' => $tenantB->id, 'user_id' => $staff->id, 'role' => 'support_staff', 'is_active' => true]);
    }

    public function test_staff_cannot_switch_workspace_to_another_shop(): void
    {
        $tenantA = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Brand B', 'slug' => 'brand-b', 'contact_email' => 'b@example.com', 'status' => 'active']);
        $staff = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenantA->id, 'user_id' => $staff->id, 'role' => 'support_staff', 'is_active' => true]);

        $this->withSession(['active_tenant_id' => $tenantB->id])
            ->actingAs($staff)
            ->get('/workspace/dashboard')
            ->assertOk()
            ->assertSee('Brand A')
            ->assertDontSee('Brand B');

        $this->assertSame($tenantA->id, session('active_tenant_id'));
    }
}

