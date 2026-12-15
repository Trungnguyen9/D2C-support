<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\Customer\CustomerProfileService;
use App\Services\Order\CartService;
use App\Services\Order\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, Tenant $tenant, CartService $cart, CustomerProfileService $profiles): View|RedirectResponse
    {
        $items = $cart->getItems($request, $tenant->id);
        if ($items === []) {
            return redirect()->route('storefront.cart.index', $tenant)->with('error', 'Your cart is empty.');
        }

        $profile = $profiles->resolveForAccount($tenant, $request->user());
        $total = collect($items)->sum('subtotal');

        return view('storefront.checkout.create', compact('tenant', 'items', 'total', 'profile'));
    }

    public function store(
        Request $request,
        Tenant $tenant,
        CartService $cart,
        CustomerProfileService $profiles,
        OrderService $orders
    ): RedirectResponse {
        $validated = $request->validate([
            'shipping_name' => ['required', 'string', 'max:120'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $items = $cart->getItems($request, $tenant->id);
        $profile = $profiles->resolveForAccount($tenant, $request->user());

        $order = $orders->placeCodOrder($tenant, $profile, $items, $validated);
        $cart->clear($request, $tenant->id);

        return redirect()
            ->route('storefront.orders.show', ['tenant' => $tenant, 'order' => $order])
            ->with('success', "Order {$order->order_number} placed successfully (COD).");
    }
}

