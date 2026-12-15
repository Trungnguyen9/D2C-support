<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Auth\TenantAwareSessionGuard $guard */
        $guard = auth('customer');
        $account = $guard->user();
        $tenantId = app(TenantContext::class)->id();

        if (! $account || ! $account->is_active || (int) $account->tenant_id !== (int) $tenantId) {
            $guard->logout();

            return redirect()->route('storefront.login', ['tenant' => app(TenantContext::class)->getTenant()]);
        }

        $request->setUserResolver(fn () => $account);

        return $next($request);
    }
}
