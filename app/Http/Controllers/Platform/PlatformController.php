<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\Conversation;
use App\Models\Tenant;
use App\Services\Platform\PlatformTenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformController extends Controller
{
    public function dashboard(): View
    {
        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::where('status', 'active')->count(),
            'suspended_tenants' => Tenant::where('status', 'suspended')->count(),
            'total_conversations' => Conversation::withoutGlobalScope('tenant')->count(),
            'total_tokens' => (int) AiUsageLog::withoutGlobalScope('tenant')->sum('total_tokens'),
        ];

        $recentTenants = Tenant::query()->latest()->limit(8)->get();

        return view('platform.dashboard', compact('stats', 'recentTenants'));
    }

    public function tenants(Request $request): View
    {
        $query = Tenant::query()->withCount(['memberships']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%");
            });
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('platform.tenants.index', compact('tenants'));
    }

    public function showTenant(Tenant $tenant): View
    {
        $tenant->load('memberships.user');

        $usage = [
            'conversations' => Conversation::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count(),
            'tokens' => (int) AiUsageLog::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->sum('total_tokens'),
        ];

        return view('platform.tenants.show', compact('tenant', 'usage'));
    }

    public function updateStatus(Request $request, Tenant $tenant, PlatformTenantService $service): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,inactive'],
        ]);

        $service->updateStatus($tenant, $validated['status'], $request->user(), $request->ip());

        return back()->with('success', "Tenant {$tenant->name} status updated to {$validated['status']}.");
    }
}

