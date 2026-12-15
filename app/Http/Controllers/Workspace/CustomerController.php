<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = CustomerProfile::query()->withCount('orders');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->latest()->paginate(15)->withQueryString();

        return view('workspace.customers.index', compact('customers'));
    }

    public function show(CustomerProfile $customer): View
    {
        $customer->load(['orders.items', 'conversations']);

        return view('workspace.customers.show', compact('customer'));
    }
}

