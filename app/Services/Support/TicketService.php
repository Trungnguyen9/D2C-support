<?php

namespace App\Services\Support;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function create(array $data, User $actor): Ticket
    {
        $tenantId = $this->tenantContext->id();

        return DB::transaction(function () use ($tenantId, $data, $actor): Ticket {
            $ticket = Ticket::create([
                'tenant_id' => $tenantId,
                'ticket_number' => 'TKT-' . now()->format('ymd') . '-' . Str::upper(Str::random(5)),
                'customer_profile_id' => $data['customer_profile_id'],
                'conversation_id' => $data['conversation_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'assigned_staff_id' => $data['assigned_staff_id'] ?? $actor->id,
                'subject' => $data['subject'],
                'category' => $data['category'] ?? 'general',
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'open',
                'description' => $data['description'],
            ]);

            return $ticket;
        });
    }

    public function addMessage(Ticket $ticket, User $actor, string $body, bool $isInternalNote = false): TicketMessage
    {
        return TicketMessage::create([
            'tenant_id' => $ticket->tenant_id,
            'ticket_id' => $ticket->id,
            'user_id' => $actor->id,
            'is_internal_note' => $isInternalNote,
            'body' => $body,
            'created_at' => now(),
        ]);
    }
}

