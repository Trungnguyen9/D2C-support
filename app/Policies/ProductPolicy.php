<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return app(TenantContext::class)->hasTenant();
    }

    public function view(User $user, Product $product): bool
    {
        return $product->tenant_id === app(TenantContext::class)->id();
    }

    public function create(User $user): bool
    {
        $membership = app(TenantContext::class)->getMembership();

        return $membership !== null && $membership->isAdmin();
    }

    public function update(User $user, Product $product): bool
    {
        $context = app(TenantContext::class);

        return $product->tenant_id === $context->id()
            && $context->getMembership()?->isAdmin() === true;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }
}

