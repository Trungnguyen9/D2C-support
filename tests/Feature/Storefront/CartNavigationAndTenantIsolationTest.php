<?php

namespace Tests\Feature\Storefront;

use App\Models\CustomerAccount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartNavigationAndTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_navigation_includes_profile_cart_orders_chat_tickets_and_logout(): void
    {
        $tenant = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $customer = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer A', 'email' => 'a@example.com', 'password' => 'Password123!', 'is_active' => true]);

        $this->actingAs($customer, 'customer')
            ->get('/t/brand-a')
            ->assertOk()
            ->assertSee(route('storefront.profile.edit', $tenant), false)
            ->assertSee(route('storefront.cart.index', $tenant), false)
            ->assertSee(route('storefront.orders.index', $tenant), false)
            ->assertSee(route('storefront.chat.index', $tenant), false)
            ->assertSee(route('storefront.tickets.index', $tenant), false)
            ->assertSee(route('storefront.logout', $tenant), false);
    }

    public function test_cart_page_and_contents_are_scoped_to_the_current_tenant(): void
    {
        $tenantA = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Brand B', 'slug' => 'brand-b', 'contact_email' => 'b@example.com', 'status' => 'active']);
        $productA = Product::create(['tenant_id' => $tenantA->id, 'name' => 'Brand A Product', 'slug' => 'a-product', 'is_active' => true]);
        $productB = Product::create(['tenant_id' => $tenantB->id, 'name' => 'Brand B Product', 'slug' => 'b-product', 'is_active' => true]);
        $variantA = ProductVariant::create(['tenant_id' => $tenantA->id, 'product_id' => $productA->id, 'sku' => 'A-1', 'name' => 'A', 'price' => 100, 'stock_qty' => 10, 'is_active' => true]);
        $variantB = ProductVariant::create(['tenant_id' => $tenantB->id, 'product_id' => $productB->id, 'sku' => 'B-1', 'name' => 'B', 'price' => 200, 'stock_qty' => 10, 'is_active' => true]);

        $this->post('/t/brand-a/cart/add', ['variant_id' => $variantA->id, 'quantity' => 1])->assertRedirect('/t/brand-a/cart');
        $this->post('/t/brand-b/cart/add', ['variant_id' => $variantB->id, 'quantity' => 2])->assertRedirect('/t/brand-b/cart');

        $this->get('/t/brand-a/cart')->assertOk()->assertSee('Brand A Product')->assertDontSee('Brand B Product');
        $this->get('/t/brand-b/cart')->assertOk()->assertSee('Brand B Product')->assertDontSee('Brand A Product');
    }

    public function test_guest_cart_merges_on_login_and_is_private_to_each_customer_account(): void
    {
        $tenant = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $product = Product::create(['tenant_id' => $tenant->id, 'name' => 'Private Cart Product', 'slug' => 'private-cart-product', 'is_active' => true]);
        $variant = ProductVariant::create(['tenant_id' => $tenant->id, 'product_id' => $product->id, 'sku' => 'PRIVATE-1', 'name' => 'Standard', 'price' => 100, 'stock_qty' => 10, 'is_active' => true]);
        CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer A', 'email' => 'a@example.com', 'password' => 'Password123!', 'is_active' => true]);
        CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer B', 'email' => 'b@example.com', 'password' => 'Password123!', 'is_active' => true]);

        $this->post('/t/brand-a/cart/add', ['variant_id' => $variant->id, 'quantity' => 1])->assertRedirect('/t/brand-a/cart');
        $this->post('/t/brand-a/login', ['email' => 'a@example.com', 'password' => 'Password123!'])->assertRedirect();
        $this->get('/t/brand-a/cart')->assertOk()->assertSee('Private Cart Product');

        $this->post('/t/brand-a/cart/add', ['variant_id' => $variant->id, 'quantity' => 1])->assertRedirect();
        $this->post('/t/brand-a/login', ['email' => 'b@example.com', 'password' => 'Password123!'])->assertRedirect();
        $this->get('/t/brand-a/cart')->assertOk()->assertDontSee('Private Cart Product');

        $this->post('/t/brand-a/login', ['email' => 'a@example.com', 'password' => 'Password123!'])->assertRedirect();
        $this->get('/t/brand-a/cart')->assertOk()->assertSee('Private Cart Product');
    }

    public function test_previous_tenant_only_cart_is_preserved_when_customer_logs_in(): void
    {
        $tenant = Tenant::create(['name' => 'Brand A', 'slug' => 'brand-a', 'contact_email' => 'a@example.com', 'status' => 'active']);
        $product = Product::create(['tenant_id' => $tenant->id, 'name' => 'Existing Cart Product', 'slug' => 'existing-cart-product', 'is_active' => true]);
        $variant = ProductVariant::create(['tenant_id' => $tenant->id, 'product_id' => $product->id, 'sku' => 'EXISTING-1', 'name' => 'Standard', 'price' => 100, 'stock_qty' => 10, 'is_active' => true]);
        CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer A', 'email' => 'a@example.com', 'password' => 'Password123!', 'is_active' => true]);

        $this->withSession(["cart.tenant.{$tenant->id}" => [$variant->id => 1]])
            ->post('/t/brand-a/login', ['email' => 'a@example.com', 'password' => 'Password123!'])
            ->assertRedirect();

        $this->get('/t/brand-a/cart')->assertOk()->assertSee('Existing Cart Product');
    }
}