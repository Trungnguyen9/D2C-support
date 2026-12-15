<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\TenantMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $memberships = $user->memberships()->with('tenant')->where('is_active', true)->get();

        return view('workspace.profile.edit', compact('user', 'memberships'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if (! empty($validated['password'])) {
            if (! $validated['current_password'] || ! Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'The current password is incorrect.']);
            }
            $user->password = $validated['password'];
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    public function switchTenant(Request $request): RedirectResponse
    {
        $validated = $request->validate(['tenant_id' => ['required', 'integer']]);
        $membership = TenantMembership::query()
            ->where('tenant_id', $validated['tenant_id'])
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->with('tenant')
            ->first();

        if (! $membership || ! $membership->tenant || ! $membership->tenant->isActive()) {
            abort(403, 'You do not have access to this shop.');
        }

        $request->session()->put('active_tenant_id', $membership->tenant_id);

        return redirect()->route('workspace.dashboard')->with('success', 'Active shop changed.');
    }
}
