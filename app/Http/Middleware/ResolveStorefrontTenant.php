<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveStorefrontTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenantParam = $request->route('tenant');

        $tenant = $tenantParam instanceof Tenant
            ? $tenantParam
            : Tenant::query()->where('slug', (string) $tenantParam)->firstOrFail();

        if (! $tenant->isActive()) {
            abort(403, 'This business workspace is currently unavailable.');
        }

        $this->tenantContext->setTenant($tenant);

        return $next($request);
    }
}

