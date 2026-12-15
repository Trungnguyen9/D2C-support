<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        $context = app(TenantContext::class);
        if ($order->tenant_id !== $context->id()) {
            return false;
        }

        if ($context->getMembership()?->is_active) {
            return true;
        }

        return $order->customerProfile?->user_id === $user->id;
    }

    public function updateStatus(User $user, Order $order): bool
    {
        $context = app(TenantContext::class);

        return $order->tenant_id === $context->id()
            && $context->getMembership()?->is_active === true;
    }
}

