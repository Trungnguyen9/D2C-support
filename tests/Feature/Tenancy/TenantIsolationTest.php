<?php

namespace Tests\Feature\Tenancy;

use App\Models\Category;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_belongs_to_tenant_scope_isolates_records_by_active_tenant(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Brand Alpha',
            'slug' => 'alpha',
            'contact_email' => 'alpha@example.com',
            'status' => 'active',
        ]);

        $tenantB = Tenant::create([
            'name' => 'Brand Beta',
            'slug' => 'beta',
            'contact_email' => 'beta@example.com',
            'status' => 'active',
        ]);

        /** @var TenantContext $context */
        $context = app(TenantContext::class);

        $context->setTenant($tenantA);
        $catA = Category::create(['name' => 'Skincare', 'slug' => 'skincare']);

        $context->setTenant($tenantB);
        $catB = Category::create(['name' => 'Footwear', 'slug' => 'footwear']);

        $context->setTenant($tenantA);
        $visible = Category::all();

        $this->assertCount(1, $visible);
        $this->assertSame($catA->id, $visible->first()->id);
        $this->assertDatabaseHas('categories', ['id' => $catB->id, 'tenant_id' => $tenantB->id]);
    }

    public function test_storefront_blocks_suspended_tenant(): void
    {
        Tenant::create([
            'name' => 'Suspended Brand',
            'slug' => 'suspended-brand',
            'contact_email' => 's@example.com',
            'status' => 'suspended',
        ]);

        $response = $this->get('/t/suspended-brand');

        $response->assertStatus(403);
    }

    public function test_workspace_ignores_client_supplied_tenant_id_and_uses_membership(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Brand Alpha',
            'slug' => 'alpha',
            'contact_email' => 'alpha@example.com',
            'status' => 'active',
        ]);

        $tenantB = Tenant::create([
            'name' => 'Brand Beta',
            'slug' => 'beta',
            'contact_email' => 'beta@example.com',
            'status' => 'active',
        ]);

        $userA = User::factory()->create();
        TenantMembership::create([
            'tenant_id' => $tenantA->id,
            'user_id' => $userA->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($userA)->get('/workspace/dashboard?tenant_id=' . $tenantB->id);

        $response->assertOk();
        $this->assertSame($tenantA->id, app(TenantContext::class)->id());
    }
}

