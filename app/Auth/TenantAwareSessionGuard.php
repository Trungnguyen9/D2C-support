<?php

namespace App\Auth;

use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\SessionGuard;

class TenantAwareSessionGuard extends SessionGuard
{
    private ?int $tenantIdForUser = null;

    public function getName()
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId
            ? 'login_customer_tenant_'.$tenantId.'_'.sha1(static::class)
            : 'login_customer_unscoped_'.sha1(static::class);
    }

    public function getRecallerName()
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId
            ? 'remember_customer_tenant_'.$tenantId.'_'.sha1(static::class)
            : 'remember_customer_unscoped_'.sha1(static::class);
    }

    public function user()
    {
        $tenantId = app(TenantContext::class)->id();

        if ($this->tenantIdForUser !== $tenantId) {
            if ($this->user && isset($this->user->tenant_id) && (int) $this->user->tenant_id === (int) $tenantId) {
                $this->tenantIdForUser = $tenantId;
            } else {
                $this->tenantIdForUser = $tenantId;
                $this->user = null;
                $this->loggedOut = false;
                $this->viaRemember = false;
                $this->recallAttempted = false;
            }
        }

        return parent::user();
    }
}
