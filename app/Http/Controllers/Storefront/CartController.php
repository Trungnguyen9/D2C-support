<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Tenant;
use App\Services\Order\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, Tenant $tenant, CartService $cart): View
    {
        $items = $cart->getItems($request, $tenant->id);
        $total = collect($items)->sum('subtotal');

        return view('storefront.cart.index', compact('tenant', 'items', 'total'));
    }

    public function add(Request $request, Tenant $tenant, CartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $variant = ProductVariant::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->findOrFail($validated['variant_id']);

        $cart->add($request, $tenant->id, $variant->id, (int) $validated['quantity']);

        return redirect()->route('storefront.cart.index', $tenant)->with('success', 'Added to cart.');
    }

    public function update(Request $request, Tenant $tenant, CartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cart->updateQuantity($request, $tenant->id, (int) $validated['variant_id'], (int) $validated['quantity']);

        return back()->with('success', 'Cart updated.');
    }
}

