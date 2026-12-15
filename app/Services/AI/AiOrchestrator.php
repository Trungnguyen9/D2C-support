<?php

namespace App\Services\AI;

use App\Models\AiConfiguration;
use App\Models\AiRun;
use App\Models\AiUsageLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Knowledge\KnowledgeRetrievalService;
use Illuminate\Support\Str;

class AiOrchestrator
{
    public function __construct(
        private readonly OpenRouterClient $client,
        private readonly PromptManager $prompts,
        private readonly KnowledgeRetrievalService $retrieval,
        private readonly ToolRegistry $toolRegistry,
        private readonly ToolExecutor $toolExecutor,
        private readonly HumanHandoffService $handoff,
    ) {}

    public function handleCustomerMessage(Conversation $conversation, Message $customerMessage): void
    {
        if ($conversation->status !== 'ai_active') {
            return;
        }

        $tenant = $conversation->tenant;
        $config = AiConfiguration::withoutGlobalScope('tenant')
            ->where('tenant_id', $conversation->tenant_id)
            ->first();

        if ($config && ! $config->is_enabled) {
            $this->handoff->escalate($conversation, 'AI assistant is disabled for this workspace.');
            return;
        }

        // Deterministic keyword handoff check
        $lowerBody = mb_strtolower($customerMessage->body);
        if ($config?->auto_handoff_enabled !== false && Str::contains($lowerBody, ['gặp nhân viên', 'nhân viên hỗ trợ', 'human agent', 'talk to human', 'speak to staff'])) {
            $this->handoff->escalate($conversation, 'Customer explicitly requested human support.');
            return;
        }

        $model = (string) config('ai.openrouter.model', 'openai/gpt-4o-mini');
        $start = hrtime(true);

        $run = AiRun::create([
            'tenant_id' => $conversation->tenant_id,
            'conversation_id' => $conversation->id,
            'trigger_message_id' => $customerMessage->id,
            'model' => $model,
            'status' => 'completed',
            'created_at' => now(),
        ]);

        try {
            $kbChunks = $this->retrieval->search($conversation->tenant_id, $customerMessage->body, 4);
            $systemPrompt = $this->prompts->buildSystemPrompt($tenant, $config, $kbChunks);

            $limit = $config?->max_context_messages ?? 12;
            $history = Message::withoutGlobalScope('tenant')
                ->where('tenant_id', $conversation->tenant_id)
                ->where('conversation_id', $conversation->id)
                ->whereIn('sender_type', ['customer', 'ai', 'staff'])
                ->latest('id')
                ->limit($limit)
                ->get()
                ->reverse()
                ->values();

            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            foreach ($history as $msg) {
                $messages[] = [
                    'role' => $msg->sender_type === 'customer' ? 'user' : 'assistant',
                    'content' => $msg->body,
                ];
            }

            $tools = $this->toolRegistry->definitions();
            $temperature = (float) ($config?->temperature ?? 0.3);

            $promptTokens = 0;
            $completionTokens = 0;
            $totalTokens = 0;
            $replyText = null;

            for ($step = 0; $step < 3; $step++) {
                $response = $this->client->chat($messages, $tools, $temperature);

                $usage = $response['usage'] ?? [];
                $promptTokens += (int) ($usage['prompt_tokens'] ?? 0);
                $completionTokens += (int) ($usage['completion_tokens'] ?? 0);
                $totalTokens += (int) ($usage['total_tokens'] ?? 0);

                $assistantMsg = $response['choices'][0]['message'];
                $toolCalls = $assistantMsg['tool_calls'] ?? [];

                if ($toolCalls === []) {
                    $replyText = trim((string) ($assistantMsg['content'] ?? ''));
                    break;
                }

                $messages[] = $assistantMsg;
                foreach ($toolCalls as $call) {
                    $fnName = $call['function']['name'] ?? '';
                    $rawArgs = $call['function']['arguments'] ?? '{}';
                    $args = json_decode(is_string($rawArgs) ? $rawArgs : '{}', true) ?: [];

                    $toolResult = $this->toolExecutor->execute($run, $conversation, $fnName, $args);

                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $call['id'] ?? 'call',
                        'content' => json_encode($toolResult),
                    ];
                }
            }

            if ($totalTokens > 0 || $promptTokens > 0) {
                AiUsageLog::create([
                    'tenant_id' => $conversation->tenant_id,
                    'ai_run_id' => $run->id,
                    'model' => $model,
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'total_tokens' => $totalTokens,
                    'created_at' => now(),
                ]);
            }

            $conversation->refresh();
            if ($conversation->status === 'waiting_human') {
                $run->update([
                    'status' => 'handoff',
                    'latency_ms' => (int) ((hrtime(true) - $start) / 1_000_000),
                ]);
                return;
            }

            $finalBody = $replyText !== null && $replyText !== ''
                ? $replyText
                : 'I am connecting you with our support staff for further assistance.';

            Message::create([
                'tenant_id' => $conversation->tenant_id,
                'conversation_id' => $conversation->id,
                'sender_type' => 'ai',
                'body' => $finalBody,
                'created_at' => now(),
            ]);

            $conversation->update(['last_message_at' => now()]);
            $run->update([
                'status' => 'completed',
                'latency_ms' => (int) ((hrtime(true) - $start) / 1_000_000),
            ]);
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'latency_ms' => (int) ((hrtime(true) - $start) / 1_000_000),
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);

            $this->handoff->escalate(
                $conversation,
                'AI service temporarily unavailable.',
                'Our AI assistant is temporarily unavailable. I have transferred your conversation to our human support team.'
            );
        }
    }
}

