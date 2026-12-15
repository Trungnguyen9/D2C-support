<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterBusinessRequest;
use App\Services\Tenant\TenantOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BusinessOnboardingController extends Controller
{
    public function create(): View
    {
        return view('auth.register-business');
    }

    public function store(RegisterBusinessRequest $request, TenantOnboardingService $onboarding): RedirectResponse
    {
        $result = $onboarding->registerBusiness($request->validated());

        Auth::login($result['user']);
        $request->session()->regenerate();
        $request->session()->put('active_tenant_id', $result['tenant']->id);

        return redirect()->route('workspace.dashboard');
    }
}

