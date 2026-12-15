<?php

namespace App\Http\Middleware;

use App\Models\TenantMembership;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveWorkspaceTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Never trust client-supplied tenant_id; always resolve from verified session & membership.
        $activeTenantId = $request->session()->get('active_tenant_id');

        $membershipQuery = TenantMembership::query()
            ->with('tenant')
            ->where('user_id', $user->id)
            ->where('is_active', true);

        $membership = $activeTenantId
            ? (clone $membershipQuery)->where('tenant_id', $activeTenantId)->first()
            : null;

        if (! $membership) {
            $membership = $membershipQuery->orderBy('id')->first();
        }

        if (! $membership || ! $membership->tenant) {
            abort(403, 'No active business workspace membership found.');
        }

        if (! $membership->tenant->isActive()) {
            abort(403, 'This business workspace is currently suspended or inactive.');
        }

        $request->session()->put('active_tenant_id', $membership->tenant_id);
        $this->tenantContext->setTenant($membership->tenant, $membership);

        return $next($request);
    }
}

