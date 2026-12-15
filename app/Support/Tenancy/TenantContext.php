<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use App\Models\TenantMembership;

class TenantContext
{
    private ?Tenant $tenant = null;

    private ?TenantMembership $membership = null;

    public function setTenant(?Tenant $tenant, ?TenantMembership $membership = null): void
    {
        $this->tenant = $tenant;
        $this->membership = $membership;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function getMembership(): ?TenantMembership
    {
        return $this->membership;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->membership = null;
    }
}

