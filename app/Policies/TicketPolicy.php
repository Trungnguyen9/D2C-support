<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use App\Models\CustomerAccount;

class TicketPolicy
{
    public function view($user, Ticket $ticket): bool
    {
        $context = app(TenantContext::class);
        if ($ticket->tenant_id !== $context->id()) return false;
        if ($context->getMembership()?->is_active) return true;
        if ($user instanceof CustomerAccount) {
            return (int) $ticket->customerProfile?->customer_account_id === (int) $user->id
                && (int) $user->tenant_id === (int) $context->id();
        }
        return false;
    }

    public function update($user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}

