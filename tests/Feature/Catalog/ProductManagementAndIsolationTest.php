<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_admin_can_create_product_with_variant_and_other_tenant_cannot_edit(): void
    {
        $tenantA = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Beta', 'slug' => 'beta', 'contact_email' => 'b@b.com', 'status' => 'active']);

        $adminA = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenantA->id, 'user_id' => $adminA->id, 'role' => 'tenant_admin', 'is_active' => true]);

        $adminB = User::factory()->create();
        TenantMembership::create(['tenant_id' => $tenantB->id, 'user_id' => $adminB->id, 'role' => 'tenant_admin', 'is_active' => true]);

        $catA = Category::create(['tenant_id' => $tenantA->id, 'name' => 'Serum', 'slug' => 'serum', 'is_active' => true]);

        $response = $this->actingAs($adminA)->post('/workspace/products', [
            'category_id' => $catA->id,
            'name' => 'Vitamin C Serum',
            'slug' => 'vitamin-c-serum',
            'short_description' => 'Brightening serum',
            'description' => 'Full description',
            'is_active' => '1',
            'variants' => [
                ['sku' => 'VITC-30ML', 'name' => '30ml', 'price' => 350000, 'stock_qty' => 20],
            ],
        ]);

        $response->assertRedirect('/workspace/products');

        $product = Product::withoutGlobalScope('tenant')->where('slug', 'vitamin-c-serum')->first();
        $this->assertNotNull($product);
        $this->assertSame($tenantA->id, $product->tenant_id);
        $this->assertDatabaseHas('product_variants', [
            'tenant_id' => $tenantA->id,
            'product_id' => $product->id,
            'sku' => 'VITC-30ML',
            'stock_qty' => 20,
        ]);

        // Cross-tenant isolation: Tenant B admin cannot view/edit Tenant A product
        $this->actingAs($adminB)->get("/workspace/products/{$product->id}/edit")->assertNotFound();

        // Storefront A shows it, Storefront B does not
        $this->get('/t/alpha')->assertOk()->assertSee('Vitamin C Serum');
        $this->get('/t/beta')->assertOk()->assertDontSee('Vitamin C Serum');
    }
}

