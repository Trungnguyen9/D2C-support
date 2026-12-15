<?php

namespace Tests\Feature\Chat;

use App\Models\AiConfiguration;
use App\Models\Conversation;
use App\Models\Tenant;
use App\Models\User;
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

        $customerA = User::factory()->create();
        $customerB = User::factory()->create();

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Xin chào! Tôi có thể giúp gì cho bạn?']]],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 10, 'total_tokens' => 30],
            ], 200),
        ]);

        $this->actingAs($customerA)->post('/t/alpha/chat', ['subject' => 'Shipping question'])->assertRedirect();

        $conversation = Conversation::withoutGlobalScope('tenant')->first();
        $this->assertNotNull($conversation);

        $this->actingAs($customerA)
            ->postJson("/t/alpha/chat/{$conversation->id}/messages", ['body' => 'Shop giao hàng mất bao lâu?'])
            ->assertOk();

        $poll = $this->actingAs($customerA)
            ->getJson("/t/alpha/chat/{$conversation->id}/messages")
            ->assertOk()
            ->json();

        $this->assertCount(2, $poll['messages']);
        $this->assertSame('ai', $poll['messages'][1]['sender_type']);

        // Customer B cannot read Customer A's conversation
        $this->actingAs($customerB)
            ->getJson("/t/alpha/chat/{$conversation->id}/messages")
            ->assertStatus(403);
    }
}

