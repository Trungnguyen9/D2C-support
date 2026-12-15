<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\CustomerAccount;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Auth\Authenticatable;

class ConversationPolicy
{
    public function view(Authenticatable $user, Conversation $conversation): bool
    {
        $context = app(TenantContext::class);
        if ($conversation->tenant_id !== $context->id()) return false;
        if ($context->getMembership()?->is_active) return true;
        if ($user instanceof CustomerAccount) {
            return (int) $conversation->customerProfile?->customer_account_id === (int) $user->id
                && (int) $user->tenant_id === (int) $context->id();
        }
        return false;
    }

    public function sendMessage(Authenticatable $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation) && $conversation->status !== 'closed';
    }

    public function manageAsStaff(Authenticatable $user, Conversation $conversation): bool
    {
        $context = app(TenantContext::class);

        return $conversation->tenant_id === $context->id()
            && $context->getMembership()?->is_active === true;
    }
}

