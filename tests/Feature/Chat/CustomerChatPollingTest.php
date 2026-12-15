<?php

namespace Tests\Feature\Chat;

use App\Models\AiConfiguration;
use App\Models\Conversation;
use App\Models\CustomerAccount;
use App\Models\CustomerProfile;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerChatPollingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_start_chat_send_message_and_poll_ai_reply(): void
    {
        $tenant = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        AiConfiguration::create(['tenant_id' => $tenant->id, 'is_enabled' => true]);

        $customerA = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer A', 'email' => 'a@example.com', 'password' => 'Password123!', 'is_active' => true]);
        $profileA = CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $customerA->id, 'full_name' => 'Customer A']);
        $customerB = CustomerAccount::create(['tenant_id' => $tenant->id, 'name' => 'Customer B', 'email' => 'b@example.com', 'password' => 'Password123!', 'is_active' => true]);
        CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $customerB->id, 'full_name' => 'Customer B']);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Xin chào! Tôi có thể giúp gì cho bạn?']]],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 10, 'total_tokens' => 30],
            ], 200),
        ]);

        $this->actingAs($customerA, 'customer')->post('/t/alpha/chat', ['subject' => 'Shipping question'])->assertRedirect();
        $conversation = Conversation::withoutGlobalScope('tenant')->where('customer_profile_id', $profileA->id)->first();
        $this->assertNotNull($conversation);

        $this->actingAs($customerA, 'customer')
            ->postJson("/t/alpha/chat/{$conversation->id}/messages", ['body' => 'Shop giao hàng mất bao lâu?'])
            ->assertOk();

        $poll = $this->actingAs($customerA, 'customer')
            ->getJson("/t/alpha/chat/{$conversation->id}/messages")
            ->assertOk()
            ->json();

        $this->assertCount(2, $poll['messages']);
        $this->assertSame('ai', $poll['messages'][1]['sender_type']);

        $this->actingAs($customerB, 'customer')
            ->getJson("/t/alpha/chat/{$conversation->id}/messages")
            ->assertStatus(403);
    }

    public function test_real_customer_login_can_chat_and_ai_reply_uses_the_customer_guard_identity(): void
    {
        $tenant = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        AiConfiguration::create(['tenant_id' => $tenant->id, 'is_enabled' => true]);
        $customer = CustomerAccount::create([
            'tenant_id' => $tenant->id,
            'name' => 'Customer A',
            'email' => 'a@example.com',
            'password' => 'Password123!',
            'is_active' => true,
        ]);
        CustomerProfile::create(['tenant_id' => $tenant->id, 'customer_account_id' => $customer->id, 'full_name' => 'Customer A']);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Hello from the mocked assistant.']]],
                'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 5, 'total_tokens' => 10],
            ], 200),
        ]);

        $this->post('/t/alpha/login', ['email' => 'a@example.com', 'password' => 'Password123!'])->assertRedirect();
        $this->get('/t/alpha/chat')->assertOk()->assertSee('New Chat');
        $this->post('/t/alpha/chat', ['subject' => 'Question'])->assertRedirect();
        $conversation = Conversation::withoutGlobalScope('tenant')->firstOrFail();

        $this->postJson("/t/alpha/chat/{$conversation->id}/messages", ['body' => 'Can you help me?'])->assertOk();
        $this->getJson("/t/alpha/chat/{$conversation->id}/messages")
            ->assertOk()
            ->assertJsonFragment(['sender_type' => 'ai', 'body' => 'Hello from the mocked assistant.']);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'customer',
            'sender_customer_account_id' => $customer->id,
            'sender_user_id' => null,
            'body' => 'Can you help me?',
        ]);
        Http::assertSentCount(1);
    }

    public function test_customer_cannot_open_another_shop_conversation(): void
    {
        $tenantA = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Beta', 'slug' => 'beta', 'contact_email' => 'b@b.com', 'status' => 'active']);
        $customerA = CustomerAccount::create(['tenant_id' => $tenantA->id, 'name' => 'Customer A', 'email' => 'a@example.com', 'password' => 'Password123!', 'is_active' => true]);
        $profileB = CustomerProfile::create([
            'tenant_id' => $tenantB->id,
            'customer_account_id' => CustomerAccount::create(['tenant_id' => $tenantB->id, 'name' => 'Customer B', 'email' => 'b@example.com', 'password' => 'Password123!', 'is_active' => true])->id,
            'full_name' => 'Customer B',
        ]);
        $foreignConversation = Conversation::create([
            'tenant_id' => $tenantB->id,
            'customer_profile_id' => $profileB->id,
            'subject' => 'Private shop conversation',
            'status' => 'ai_active',
        ]);

        $this->post('/t/alpha/login', ['email' => $customerA->email, 'password' => 'Password123!'])->assertRedirect();
        $this->getJson("/t/beta/chat/{$foreignConversation->id}/messages")
            ->assertRedirect('/t/beta/login');
    }
}

