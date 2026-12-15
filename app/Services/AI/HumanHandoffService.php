<?php

namespace App\Services\AI;

use App\Models\Conversation;
use App\Models\Message;

class HumanHandoffService
{
    public function escalate(Conversation $conversation, string $reason, ?string $customerNotice = null): void
    {
        if ($conversation->status === 'waiting_human' || $conversation->status === 'human_active') {
            return;
        }

        $conversation->update([
            'status' => 'waiting_human',
            'handoff_reason' => mb_substr($reason, 0, 250),
            'handoff_at' => now(),
            'last_message_at' => now(),
        ]);

        Message::create([
            'tenant_id' => $conversation->tenant_id,
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'body' => $customerNotice ?? 'This conversation has been transferred to our support team. A staff member will reply shortly.',
            'created_at' => now(),
        ]);
    }
}

