<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Tenant;
use App\Services\Customer\CustomerProfileService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request, Tenant $tenant, CustomerProfileService $profiles): View
    {
        $profile = $profiles->resolveForAccount($tenant, $request->user());
        $orders = Order::query()
            ->with('items')
            ->where('customer_profile_id', $profile->id)
            ->latest('placed_at')
            ->paginate(10);

        return view('storefront.orders.index', compact('tenant', 'orders'));
    }

    public function show(Tenant $tenant, Order $order): View
    {
        $this->authorize('view', $order);
        $order->load('items');

        return view('storefront.orders.show', compact('tenant', 'order'));
    }
}

