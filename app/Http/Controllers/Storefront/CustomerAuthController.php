<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CustomerAccount;
use App\Models\Tenant;
use App\Services\Order\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function showLogin(Tenant $tenant): View
    {
        return view('storefront.auth.login', compact('tenant'));
    }

    public function login(Request $request, Tenant $tenant, CartService $cart): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['tenant_id'] = $tenant->id;
        $credentials['is_active'] = true;

        /** @var \App\Auth\TenantAwareSessionGuard $guard */
        $guard = auth('customer');
        if (! $guard->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid email or password for this shop.'])->onlyInput('email');
        }

        $account = $guard->user();
        if ($account instanceof CustomerAccount) {
            $cart->mergeGuestCartIntoCustomer($request, $tenant->id, $account);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('storefront.home', $tenant));
    }

    public function showRegister(Tenant $tenant): View
    {
        return view('storefront.auth.register', compact('tenant'));
    }

    public function register(Request $request, Tenant $tenant, CartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required', 'email', 'max:191',
                Rule::unique('customer_accounts', 'email')->where(fn ($query) => $query->where('tenant_id', $tenant->id)),
            ],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $account = CustomerAccount::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $account->profile()->withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'full_name' => $validated['name'],
        ]);

        /** @var \App\Auth\TenantAwareSessionGuard $guard */
        $guard = auth('customer');
        $guard->login($account);
        $cart->mergeGuestCartIntoCustomer($request, $tenant->id, $account);
        $request->session()->regenerate();

        return redirect()->route('storefront.home', $tenant);
    }

    public function logout(Request $request, Tenant $tenant): RedirectResponse
    {
        /** @var \App\Auth\TenantAwareSessionGuard $guard */
        $guard = auth('customer');
        $guard->logout();

        return redirect()->route('storefront.home', $tenant);
    }

    public function showForgotPassword(Tenant $tenant): View
    {
        return view('storefront.auth.forgot-password', compact('tenant'));
    }

    public function forgotPassword(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:191']]);

        $account = CustomerAccount::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->first();

        if ($account) {
            $plainToken = Str::random(64);
            DB::table('customer_password_reset_tokens')->updateOrInsert(
                ['tenant_id' => $tenant->id, 'email' => $account->email],
                ['token' => Hash::make($plainToken), 'created_at' => now()],
            );

            $request->session()->flash('customer_reset_token', $plainToken);
            $request->session()->flash('customer_reset_email', $account->email);
        }

        return back()->with('status', 'If an account exists for this email in this shop, reset instructions have been generated.');
    }

    public function showResetPassword(Request $request, Tenant $tenant): View
    {
        $token = (string) $request->query('token', '');
        $email = (string) $request->query('email', '');

        return view('storefront.auth.reset-password', compact('tenant', 'token', 'email'));
    }

    public function resetPassword(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $row = DB::table('customer_password_reset_tokens')
            ->where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->first();

        if (! $row || ! Hash::check($validated['token'], $row->token) || now()->diffInMinutes($row->created_at) > 60) {
            return back()->withErrors(['email' => 'This password reset token is invalid or expired.'])->onlyInput('email');
        }

        $account = CustomerAccount::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->first();

        if (! $account) {
            return back()->withErrors(['email' => 'This account could not be found.'])->onlyInput('email');
        }

        $account->password = $validated['password'];
        $account->save();

        DB::table('customer_password_reset_tokens')
            ->where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->delete();

        return redirect()->route('storefront.login', $tenant)->with('status', 'Password updated successfully.');
    }
}
