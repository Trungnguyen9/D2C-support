<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::query()->with('customerProfile');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->latest('placed_at')->paginate(15)->withQueryString();

        return view('workspace.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);
        $order->load(['customerProfile', 'items']);
        $allowedTransitions = OrderService::ALLOWED_TRANSITIONS[$order->status] ?? [];

        return view('workspace.orders.show', compact('order', 'allowedTransitions'));
    }

    public function updateStatus(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        $this->authorize('updateStatus', $order);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,shipping,completed,cancelled'],
        ]);

        $service->updateStatus($order, $validated['status']);

        return back()->with('success', "Order {$order->order_number} updated to {$validated['status']}.");
    }
}

