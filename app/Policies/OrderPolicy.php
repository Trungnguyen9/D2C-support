<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Models\CustomerAccount;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Auth\Authenticatable;

class OrderPolicy
{
    public function view(Authenticatable $user, Order $order): bool
    {
        $context = app(TenantContext::class);
        if ($order->tenant_id !== $context->id()) return false;
        if ($context->getMembership()?->is_active) return true;
        if ($user instanceof CustomerAccount) {
            return (int) $order->customerProfile?->customer_account_id === (int) $user->id
                && (int) $user->tenant_id === (int) $context->id();
        }
        return false;
    }

    public function updateStatus(User $user, Order $order): bool
    {
        $context = app(TenantContext::class);

        return $order->tenant_id === $context->id()
            && $context->getMembership()?->is_active === true;
    }
}

