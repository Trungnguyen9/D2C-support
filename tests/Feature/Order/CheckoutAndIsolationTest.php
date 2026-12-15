<?php

namespace Tests\Feature\Order;

use App\Models\CustomerAccount;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_to_cart_and_place_cod_order_decrementing_stock(): void
    {
        $tenant = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        $product = Product::create(['tenant_id' => $tenant->id, 'name' => 'Cleanser', 'slug' => 'cleanser', 'is_active' => true]);
        $variant = ProductVariant::create(['tenant_id' => $tenant->id, 'product_id' => $product->id, 'sku' => 'CLN-100', 'name' => '100ml', 'price' => 200000, 'stock_qty' => 5, 'is_active' => true]);

        $customer = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer A', 'email' => 'a@example.com', 'password' => 'Password123!', 'is_active' => true]);
        CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $customer->id, 'full_name' => 'Customer A']);
        $otherCustomer = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer B', 'email' => 'b@example.com', 'password' => 'Password123!', 'is_active' => true]);
        CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $otherCustomer->id, 'full_name' => 'Customer B']);

        $this->actingAs($customer, 'customer')->post('/t/alpha/cart/add', ['variant_id' => $variant->id, 'quantity' => 2])->assertRedirect('/t/alpha/cart');
        $response = $this->actingAs($customer, 'customer')->post('/t/alpha/checkout', ['shipping_name' => 'Tran Thi B', 'shipping_phone' => '0901234567', 'shipping_address' => '123 Le Loi, Q1, HCM']);
        $response->assertRedirect('/t/alpha/cart');
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_qty' => 3]);

        $order = Order::withoutGlobalScope('tenant')->first();
        $this->assertNotNull($order);
        $this->assertSame('pending', $order->status);
        $this->assertSame(400000.0, $order->total_amount);

        $this->actingAs($customer, 'customer')->get("/t/alpha/orders/{$order->id}")->assertOk()->assertSee($order->order_number);
        $this->actingAs($otherCustomer, 'customer')->get("/t/alpha/orders/{$order->id}")->assertStatus(403);
    }

    public function test_checkout_rejects_when_stock_is_insufficient(): void
    {
        $tenant = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        $product = Product::create(['tenant_id' => $tenant->id, 'name' => 'Cleanser', 'slug' => 'cleanser', 'is_active' => true]);
        $variant = ProductVariant::create(['tenant_id' => $tenant->id, 'product_id' => $product->id, 'sku' => 'CLN-100', 'name' => '100ml', 'price' => 200000, 'stock_qty' => 1, 'is_active' => true]);
        $customer = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer A', 'email' => 'a@example.com', 'password' => 'Password123!', 'is_active' => true]);
        CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $customer->id, 'full_name' => 'Customer A']);

        $this->actingAs($customer, 'customer')->post('/t/alpha/cart/add', ['variant_id' => $variant->id, 'quantity' => 3]);
        $response = $this->actingAs($customer, 'customer')->post('/t/alpha/checkout', ['shipping_name' => 'Tran Thi B', 'shipping_phone' => '0901234567', 'shipping_address' => '123 Le Loi']);
        $response->assertSessionHasErrors();
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_qty' => 1]);
    }
}

