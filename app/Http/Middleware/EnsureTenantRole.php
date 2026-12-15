<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantRole
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $membership = $this->tenantContext->getMembership();

        if (! $membership || ! $membership->is_active) {
            abort(403, 'Active tenant membership required.');
        }

        if ($roles !== [] && ! in_array($membership->role, $roles, true)) {
            abort(403, 'You do not have permission to access this workspace area.');
        }

        return $next($request);
    }
}

