<?php

namespace Tests\Feature\Auth;

use App\Models\AiConfiguration;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}

