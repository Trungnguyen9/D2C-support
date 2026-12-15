<?php

namespace Tests\Feature\Auth;

use App\Models\CustomerAccount;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAuthIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createShops(): array
    {
        $a = Tenant::create(['name' => 'Shop A', 'slug' => 'shop-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $b = Tenant::create(['name' => 'Shop B', 'slug' => 'shop-b', 'contact_email' => 'b@example.com', 'status' => 'active']);

        return [$a, $b];
    }

    public function test_same_email_can_register_independently_and_isolated_login_logout_reset_and_remember_work(): void
    {
        [$a, $b] = $this->createShops();

        $this->post('/t/shop-a/register', ['name' => 'Customer A', 'email' => 'same@example.com', 'password' => 'PasswordA123!', 'password_confirmation' => 'PasswordA123!'])->assertRedirect('/t/shop-a');
        $this->post('/t/shop-b/register', ['name' => 'Customer B', 'email' => 'same@example.com', 'password' => 'PasswordB123!', 'password_confirmation' => 'PasswordB123!'])->assertRedirect('/t/shop-b');

        $this->assertDatabaseHas('customer_accounts', ['tenant_id' => $a->id, 'email' => 'same@example.com']);
        $this->assertDatabaseHas('customer_accounts', ['tenant_id' => $b->id, 'email' => 'same@example.com']);

        $this->post('/t/shop-a/register', ['name' => 'Duplicate', 'email' => 'same@example.com', 'password' => 'PasswordC123!', 'password_confirmation' => 'PasswordC123!'])->assertSessionHasErrors('email');

        $this->app->make(TenantContext::class)->clear();
        auth('customer')->logout();

        /** @var \App\Auth\TenantAwareSessionGuard $guard */
        $guard = auth('customer');

        $this->post('/t/shop-a/login', ['email' => 'same@example.com', 'password' => 'PasswordA123!', 'remember' => '1'])->assertRedirect('/t/shop-a');
        $this->assertAuthenticatedAs(CustomerAccount::withoutGlobalScope('tenant')->where('tenant_id', $a->id)->first(), 'customer');

        $this->post('/t/shop-b/login', ['email' => 'same@example.com', 'password' => 'PasswordB123!', 'remember' => '1'])->assertRedirect('/t/shop-b');
        $this->assertAuthenticatedAs(CustomerAccount::withoutGlobalScope('tenant')->where('tenant_id', $b->id)->first(), 'customer');

        $this->post('/t/shop-b/login', ['email' => 'same@example.com', 'password' => 'WrongPassword123!'])->assertSessionHasErrors('email');

        $this->post('/t/shop-a/logout')->assertRedirect("/t/{$a->slug}");
        $this->post('/t/shop-b/login', ['email' => 'same@example.com', 'password' => 'PasswordB123!'])->assertRedirect('/t/shop-b');

        $accountA = CustomerAccount::withoutGlobalScope('tenant')->where('tenant_id', $a->id)->where('email', 'same@example.com')->firstOrFail();
        $accountB = CustomerAccount::withoutGlobalScope('tenant')->where('tenant_id', $b->id)->where('email', 'same@example.com')->firstOrFail();
        $plainToken = 'tenant-a-reset-token';
        DB::table('customer_password_reset_tokens')->insert(['tenant_id' => $a->id, 'email' => 'same@example.com', 'token' => Hash::make($plainToken), 'created_at' => now()]);

        $this->post('/t/shop-a/reset-password', ['email' => 'same@example.com', 'token' => $plainToken, 'password' => 'NewPasswordA123!', 'password_confirmation' => 'NewPasswordA123!'])->assertRedirect();

        $accountA->refresh();
        $accountB->refresh();
        $this->assertTrue(Hash::check('NewPasswordA123!', $accountA->password));
        $this->assertTrue(Hash::check('PasswordB123!', $accountB->password));

        $this->assertNotSame($guard->getName(), $guard->getRecallerName());
    }
}
