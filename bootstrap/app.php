<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'tenant.storefront' => \App\Http\Middleware\ResolveStorefrontTenant::class,
            'tenant.workspace' => \App\Http\Middleware\ResolveWorkspaceTenant::class,
            'super.admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'tenant.role' => \App\Http\Middleware\EnsureTenantRole::class,
            'auth.customer' => \App\Http\Middleware\AuthenticateCustomer::class,
        ]);

        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ResolveWorkspaceTenant::class,
        );
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ResolveStorefrontTenant::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
