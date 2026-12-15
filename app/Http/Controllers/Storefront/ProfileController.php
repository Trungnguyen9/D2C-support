<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\Customer\CustomerProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, Tenant $tenant, CustomerProfileService $profiles): View
    {
        $account = $request->user();
        $profile = $profiles->resolveForAccount($tenant, $account);

        return view('storefront.profile.edit', compact('tenant', 'account', 'profile'));
    }

    public function update(Request $request, Tenant $tenant, CustomerProfileService $profiles): RedirectResponse
    {
        $account = $request->user();
        $profile = $profiles->resolveForAccount($tenant, $account);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required', 'email', 'max:191',
                Rule::unique('customer_accounts', 'email')
                    ->where(fn ($query) => $query->where('tenant_id', $tenant->id))
                    ->ignore($account->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'default_address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if (! empty($validated['password'])) {
            if (! $validated['current_password'] || ! Hash::check($validated['current_password'], $account->password)) {
                return back()->withErrors(['current_password' => 'The current password is incorrect.'])->withInput();
            }
            $account->password = $validated['password'];
        }

        $account->name = $validated['name'];
        $account->email = $validated['email'];
        $account->save();

        $profile->update([
            'full_name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'default_address' => $validated['default_address'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }
}
