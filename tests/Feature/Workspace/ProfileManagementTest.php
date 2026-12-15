<?php

namespace Tests\Feature\Workspace;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_authentication_and_updates_only_the_signed_in_user(): void
    {
        $this->get('/workspace/profile')->assertRedirect('/login');

        $tenant = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $user = User::factory()->create();
        $otherUser = User::factory()->create(['name' => 'Untouched User']);
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'tenant_admin', 'is_active' => true]);

        $this->actingAs($user)->put('/workspace/profile', [
            'name' => 'Updated Self',
            'user_id' => $otherUser->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated Self', $user->fresh()->name);
        $this->assertSame('Untouched User', $otherUser->fresh()->name);
    }

    public function test_tenant_admin_and_support_staff_can_update_only_their_own_profile_and_password(): void
    {
        $tenant = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);

        foreach (['tenant_admin', 'support_staff'] as $role) {
            $user = User::factory()->create(['password' => 'OldPassword123!']);
            TenantMembership::create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($user)
                ->get('/workspace/profile')
                ->assertOk()
                ->assertSee($user->email)
                ->assertSee('readonly')
                ->assertSee('Profile');

            $this->actingAs($user)->put('/workspace/profile', [
                'name' => "Updated {$role}",
                'email' => 'changed@example.com',
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
                'is_super_admin' => true,
                'role' => 'tenant_admin',
                'tenant_id' => 99999,
            ])->assertSessionHasNoErrors();

            $user->refresh();
            $this->assertSame("Updated {$role}", $user->name);
            $this->assertNotSame('changed@example.com', $user->email);
            $this->assertTrue(Hash::check('NewPassword123!', $user->password));
            $this->assertFalse($user->is_super_admin);
            $this->assertSame($role, $user->membership()->firstOrFail()->role);
            $this->assertSame($tenant->id, $user->membership()->firstOrFail()->tenant_id);
        }
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $tenant = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $user = User::factory()->create(['password' => 'OldPassword123!']);
        TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'support_staff', 'is_active' => true]);

        $this->actingAs($user)->put('/workspace/profile', [
            'name' => $user->name,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPassword123!', $user->fresh()->password));
    }
}