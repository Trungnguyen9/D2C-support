<?php

namespace Tests\Feature\AI;

use App\Models\AiConfiguration;
use App\Models\Conversation;
use App\Models\CustomerProfile;
use App\Models\Message;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\AiOrchestrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiOrchestratorTest extends TestCase
{
    use RefreshDatabase;

    private function seedConversation(): array
    {
        $tenant = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'contact_email' => 'a@a.com', 'status' => 'active']);
        AiConfiguration::create([
            'tenant_id' => $tenant->id,
            'assistant_name' => 'Alpha Bot',
            'is_enabled' => true,
            'auto_handoff_enabled' => true,
        ]);

        $userA = User::factory()->create();
        $profileA = CustomerProfile::create(['tenant_id' => $tenant->id, 'user_id' => $userA->id, 'full_name' => 'Customer A']);

        $userB = User::factory()->create();
        $profileB = CustomerProfile::create(['tenant_id' => $tenant->id, 'user_id' => $userB->id, 'full_name' => 'Customer B']);

        $orderA = Order::create([
            'tenant_id' => $tenant->id,
            'customer_profile_id' => $profileA->id,
            'order_number' => 'ORD-ALPHA-1',
            'status' => 'shipping',
            'payment_method' => 'cod',
            'total_amount' => 300000,
            'shipping_name' => 'Customer A',
            'shipping_phone' => '090111222',
            'shipping_address' => 'HCM',
        ]);

        $orderB = Order::create([
            'tenant_id' => $tenant->id,
            'customer_profile_id' => $profileB->id,
            'order_number' => 'ORD-BETA-999',
            'status' => 'completed',
            'payment_method' => 'cod',
            'total_amount' => 999000,
            'shipping_name' => 'Customer B',
            'shipping_phone' => '090999888',
            'shipping_address' => 'HN',
        ]);

        $conversation = Conversation::create([
            'tenant_id' => $tenant->id,
            'customer_profile_id' => $profileA->id,
            'status' => 'ai_active',
            'last_message_at' => now(),
        ]);

        return compact('tenant', 'profileA', 'orderA', 'orderB', 'conversation', 'userA');
    }

    public function test_ai_executes_order_tool_strictly_for_verified_customer_and_blocks_other_customer_order(): void
    {
        $data = $this->seedConversation();

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [[
                                'id' => 'call_1',
                                'type' => 'function',
                                'function' => [
                                    'name' => 'get_order_status',
                                    'arguments' => json_encode(['order_number' => 'ORD-BETA-999']),
                                ],
                            ]],
                        ],
                    ]],
                    'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 20, 'total_tokens' => 70],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'I could not find order ORD-BETA-999 under your account.',
                        ],
                    ]],
                    'usage' => ['prompt_tokens' => 80, 'completion_tokens' => 15, 'total_tokens' => 95],
                ], 200),
        ]);

        $msg = Message::create([
            'tenant_id' => $data['tenant']->id,
            'conversation_id' => $data['conversation']->id,
            'sender_type' => 'customer',
            'sender_user_id' => $data['userA']->id,
            'body' => 'Check order ORD-BETA-999 for me',
            'created_at' => now(),
        ]);

        app(AiOrchestrator::class)->handleCustomerMessage($data['conversation'], $msg);

        $this->assertDatabaseHas('ai_tool_calls', [
            'tenant_id' => $data['tenant']->id,
            'tool_name' => 'get_order_status',
            'result_status' => 'denied',
        ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $data['conversation']->id,
            'sender_type' => 'ai',
        ]);
    }

    public function test_openrouter_failure_triggers_graceful_human_handoff(): void
    {
        $data = $this->seedConversation();

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response(['error' => 'Upstream down'], 503),
        ]);

        $msg = Message::create([
            'tenant_id' => $data['tenant']->id,
            'conversation_id' => $data['conversation']->id,
            'sender_type' => 'customer',
            'sender_user_id' => $data['userA']->id,
            'body' => 'What is my order status?',
            'created_at' => now(),
        ]);

        app(AiOrchestrator::class)->handleCustomerMessage($data['conversation'], $msg);

        $data['conversation']->refresh();
        $this->assertSame('waiting_human', $data['conversation']->status);
        $this->assertDatabaseHas('ai_runs', [
            'conversation_id' => $data['conversation']->id,
            'status' => 'failed',
        ]);
    }
}

