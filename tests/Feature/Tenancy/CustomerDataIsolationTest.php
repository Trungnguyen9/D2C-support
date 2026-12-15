<?php

namespace Tests\Feature\Tenancy;

use App\Models\Conversation;
use App\Models\CustomerAccount;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_resources_from_another_tenant(): void
    {
        $a = Tenant::create(['name' => 'Shop A', 'slug' => 'isolation-a', 'contact_email' => 'a@isolation.test', 'status' => 'active']);
        $b = Tenant::create(['name' => 'Shop B', 'slug' => 'isolation-b', 'contact_email' => 'b@isolation.test', 'status' => 'active']);

        $accountA = CustomerAccount::create(['tenant_id' => $a->id, 'name' => 'A', 'email' => 'same@isolation.test', 'password' => 'Password123!', 'is_active' => true]);
        $profileA = CustomerProfile::create(['tenant_id' => $a->id, 'customer_account_id' => $accountA->id, 'full_name' => 'A']);
        $accountB = CustomerAccount::create(['tenant_id' => $b->id, 'name' => 'B', 'email' => 'same@isolation.test', 'password' => 'Password123!', 'is_active' => true]);
        $profileB = CustomerProfile::create(['tenant_id' => $b->id, 'customer_account_id' => $accountB->id, 'full_name' => 'B']);

        $orderB = Order::create(['tenant_id' => $b->id, 'customer_profile_id' => $profileB->id, 'order_number' => 'ORD-B', 'status' => 'pending', 'payment_method' => 'cod', 'total_amount' => 100000, 'shipping_name' => 'B', 'shipping_phone' => '1', 'shipping_address' => 'B']);
        $conversationB = Conversation::create(['tenant_id' => $b->id, 'customer_profile_id' => $profileB->id, 'subject' => 'B chat', 'status' => 'ai_active', 'last_message_at' => now()]);
        $ticketB = Ticket::create(['tenant_id' => $b->id, 'customer_profile_id' => $profileB->id, 'ticket_number' => 'TKT-B', 'subject' => 'B ticket', 'category' => 'general', 'priority' => 'medium', 'status' => 'open', 'description' => 'B']);

        $this->actingAs($accountA, 'customer')->get("/t/isolation-a/orders/{$orderB->id}")->assertNotFound();
        $this->actingAs($accountA, 'customer')->getJson("/t/isolation-a/chat/{$conversationB->id}/messages")->assertNotFound();
        $this->actingAs($accountA, 'customer')->get("/t/isolation-a/tickets/{$ticketB->id}")->assertNotFound();
    }

    public function test_customer_cannot_access_another_customer_resource_in_same_tenant(): void
    {
        $tenant = Tenant::create(['name' => 'Shop', 'slug' => 'same-shop', 'contact_email' => 'shop@isolation.test', 'status' => 'active']);
        $accountA = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'A', 'email' => 'a@same.test', 'password' => 'Password123!', 'is_active' => true]);
        $profileA = CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $accountA->id, 'full_name' => 'A']);
        $accountB = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'B', 'email' => 'b@same.test', 'password' => 'Password123!', 'is_active' => true]);
        $profileB = CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $accountB->id, 'full_name' => 'B']);

        $orderB = Order::create(['tenant_id' => $tenant->id, 'customer_profile_id' => $profileB->id, 'order_number' => 'ORD-SAME-B', 'status' => 'pending', 'payment_method' => 'cod', 'total_amount' => 100000, 'shipping_name' => 'B', 'shipping_phone' => '1', 'shipping_address' => 'B']);
        $conversationB = Conversation::create(['tenant_id' => $tenant->id, 'customer_profile_id' => $profileB->id, 'subject' => 'B chat', 'status' => 'ai_active', 'last_message_at' => now()]);
        $ticketB = Ticket::create(['tenant_id' => $tenant->id, 'customer_profile_id' => $profileB->id, 'ticket_number' => 'TKT-SAME-B', 'subject' => 'B ticket', 'category' => 'general', 'priority' => 'medium', 'status' => 'open', 'description' => 'B']);

        $this->actingAs($accountA, 'customer')->get("/t/same-shop/orders/{$orderB->id}")->assertStatus(403);
        $this->actingAs($accountA, 'customer')->getJson("/t/same-shop/chat/{$conversationB->id}/messages")->assertStatus(403);
        $this->actingAs($accountA, 'customer')->get("/t/same-shop/tickets/{$ticketB->id}")->assertStatus(403);
    }
}
