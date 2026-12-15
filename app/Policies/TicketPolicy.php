<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        $context = app(TenantContext::class);

        return $ticket->tenant_id === $context->id()
            && $context->getMembership()?->is_active === true;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}

