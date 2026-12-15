<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        $context = app(TenantContext::class);
        if ($conversation->tenant_id !== $context->id()) {
            return false;
        }

        if ($context->getMembership()?->is_active) {
            return true;
        }

        return $conversation->customerProfile?->user_id === $user->id;
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation) && $conversation->status !== 'closed';
    }

    public function manageAsStaff(User $user, Conversation $conversation): bool
    {
        $context = app(TenantContext::class);

        return $conversation->tenant_id === $context->id()
            && $context->getMembership()?->is_active === true;
    }
}

