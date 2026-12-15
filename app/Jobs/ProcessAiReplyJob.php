<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\AI\AiOrchestrator;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessAiReplyJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $conversationId,
        public readonly int $messageId,
    ) {}

    public function handle(AiOrchestrator $orchestrator, TenantContext $tenantContext): void
    {
        $conversation = Conversation::withoutGlobalScope('tenant')
            ->with('tenant')
            ->where('tenant_id', $this->tenantId)
            ->find($this->conversationId);

        $message = Message::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenantId)
            ->find($this->messageId);

        if (! $conversation || ! $message || ! $conversation->tenant?->isActive()) {
            return;
        }

        $tenantContext->setTenant($conversation->tenant);

        try {
            $orchestrator->handleCustomerMessage($conversation, $message);
        } finally {
            $tenantContext->clear();
        }
    }
}

