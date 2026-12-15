<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        $memberships = TenantMembership::query()
            ->with('user')
            ->where('tenant_id', app(TenantContext::class)->id())
            ->where('role', 'support_staff')
            ->orderBy('role')
            ->get();

        return view('workspace.staff.index', compact('memberships'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
        ]);

        DB::transaction(function () use ($validated, $context): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_super_admin' => false,
                'is_active' => true,
            ]);

            TenantMembership::create([
                'tenant_id' => $context->id(),
                'user_id' => $user->id,
                'role' => 'support_staff',
                'is_active' => true,
            ]);
        });

        return back()->with('success', 'Staff account created for this shop.');
    }

    public function toggle(TenantMembership $membership, TenantContext $context): RedirectResponse
    {
        abort_unless(
            $membership->tenant_id === $context->id() && $membership->role === 'support_staff',
            404,
        );
        $membership->update(['is_active' => ! $membership->is_active]);

        return back()->with('success', 'Staff membership status updated.');
    }
}

