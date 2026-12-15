<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\BusinessOnboardingController;
use App\Http\Controllers\Platform\PlatformController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\ChatController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\OrderController as StorefrontOrderController;
use App\Http\Controllers\Storefront\CustomerAuthController;
use App\Http\Controllers\Storefront\ProfileController;
use App\Http\Controllers\Workspace\AiSettingsController;
use App\Http\Controllers\Workspace\CategoryController;
use App\Http\Controllers\Workspace\CustomerController;
use App\Http\Controllers\Workspace\DashboardController;
use App\Http\Controllers\Workspace\InboxController;
use App\Http\Controllers\Workspace\KnowledgeDocumentController;
use App\Http\Controllers\Workspace\OrderController as WorkspaceOrderController;
use App\Http\Controllers\Workspace\ProductController;
use App\Http\Controllers\Workspace\StaffController;
use App\Http\Controllers\Workspace\TicketController;
use App\Http\Controllers\Workspace\ProfileController as WorkspaceProfileController;
use App\Http\Controllers\Platform\ProfileController as PlatformProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\TicketController as StorefrontTicketController;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register-business', [BusinessOnboardingController::class, 'create'])->name('register.business');
    Route::post('/register-business', [BusinessOnboardingController::class, 'store']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('t/{tenant:slug}')
    ->middleware(['tenant.storefront'])
    ->name('storefront.')
    ->group(function () {
        Route::get('/', [CatalogController::class, 'index'])->name('home');
        Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->name('products.show');

        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
        Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');

        Route::middleware('auth.customer')->group(function () {
            Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
            Route::get('/orders', [StorefrontOrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [StorefrontOrderController::class, 'show'])->name('orders.show');

            Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
            Route::post('/chat', [ChatController::class, 'store'])->name('chat.store');
            Route::get('/chat/{conversation}/messages', [ChatController::class, 'messages'])->name('chat.messages');
            Route::post('/chat/{conversation}/messages', [ChatController::class, 'sendMessage'])->middleware('throttle:30,1')->name('chat.send');
            Route::post('/chat/{conversation}/handoff', [ChatController::class, 'requestHuman'])->name('chat.handoff');

            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

            Route::get('/tickets', [StorefrontTicketController::class, 'index'])->name('tickets.index');
            Route::post('/tickets', [StorefrontTicketController::class, 'store'])->name('tickets.store');
            Route::get('/tickets/{ticket}', [StorefrontTicketController::class, 'show'])->name('tickets.show');
        });

        Route::middleware('guest')->group(function () {
            Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
            Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
            Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
            Route::post('/register', [CustomerAuthController::class, 'register'])->name('register.store');
            Route::get('/forgot-password', [CustomerAuthController::class, 'showForgotPassword'])->name('password.request');
            Route::post('/forgot-password', [CustomerAuthController::class, 'forgotPassword'])->middleware('throttle:10,1')->name('password.email');
            Route::get('/reset-password', [CustomerAuthController::class, 'showResetPassword'])->name('password.reset');
            Route::post('/reset-password', [CustomerAuthController::class, 'resetPassword'])->name('password.update');
        });
        Route::post('/logout', [CustomerAuthController::class, 'logout'])->middleware('auth.customer')->name('logout');
    });

Route::prefix('workspace')
    ->middleware(['auth', 'tenant.workspace'])
    ->name('workspace.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/orders', [WorkspaceOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [WorkspaceOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [WorkspaceOrderController::class, 'updateStatus'])->name('orders.status');
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');

        Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
        Route::post('/inbox/{conversation}/takeover', [InboxController::class, 'takeover'])->name('inbox.takeover');
        Route::get('/inbox/{conversation}/messages', [InboxController::class, 'messages'])->name('inbox.messages');
        Route::post('/inbox/{conversation}/messages', [InboxController::class, 'sendMessage'])->name('inbox.send');
        Route::post('/inbox/{conversation}/close', [InboxController::class, 'close'])->name('inbox.close');

        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
        Route::post('/tickets/{ticket}/messages', [TicketController::class, 'addMessage'])->name('tickets.messages');

        Route::middleware('tenant.role:tenant_admin')->group(function () {
            Route::resource('categories', CategoryController::class)->only(['index', 'store', 'destroy']);
            Route::resource('products', ProductController::class)->except(['index', 'show']);
            Route::resource('knowledge', KnowledgeDocumentController::class)->except(['show']);
            Route::post('knowledge-categories', [KnowledgeDocumentController::class, 'storeCategory'])->name('knowledge.categories.store');

            Route::get('/ai-settings', [AiSettingsController::class, 'edit'])->name('ai-settings.edit');
            Route::put('/ai-settings', [AiSettingsController::class, 'update'])->name('ai-settings.update');

            Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::patch('/staff/{membership}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
        });

        Route::get('/profile', [WorkspaceProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [WorkspaceProfileController::class, 'update'])->name('profile.update');
        Route::post('/switch-tenant', [WorkspaceProfileController::class, 'switchTenant'])->name('switch-tenant');
    });

Route::prefix('platform')
    ->middleware(['auth', 'super.admin'])
    ->name('platform.')
    ->group(function () {
        Route::get('/dashboard', [PlatformController::class, 'dashboard'])->name('dashboard');
        Route::get('/tenants', [PlatformController::class, 'tenants'])->name('tenants.index');
        Route::get('/tenants/{tenant}', [PlatformController::class, 'showTenant'])->name('tenants.show');
        Route::patch('/tenants/{tenant}/status', [PlatformController::class, 'updateStatus'])->name('tenants.status');

        Route::get('/profile', [PlatformProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [PlatformProfileController::class, 'update'])->name('profile.update');
    });
