<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Services\Customer\CustomerProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request, Tenant $tenant, CustomerProfileService $profiles): View
    {
        $profile = $profiles->resolveForAccount($tenant, $request->user());
        $tickets = Ticket::query()
            ->where('customer_profile_id', $profile->id)
            ->latest()
            ->paginate(15);

        $orders = Order::query()->where('customer_profile_id', $profile->id)->latest('placed_at')->get();

        return view('storefront.tickets.index', compact('tenant', 'tickets', 'orders'));
    }

    public function store(Request $request, Tenant $tenant, CustomerProfileService $profiles): RedirectResponse
    {
        $profile = $profiles->resolveForAccount($tenant, $request->user());
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:80'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'description' => ['required', 'string', 'max:4000'],
            'order_id' => ['nullable', 'integer', Rule::exists('orders', 'id')->where(fn ($query) => $query
                ->where('tenant_id', $tenant->id)
                ->where('customer_profile_id', $profile->id))],
        ]);

        $ticket = DB::transaction(function () use ($tenant, $profile, $validated): Ticket {
            return Ticket::create([
                'tenant_id' => $tenant->id,
                'ticket_number' => 'TKT-' . now()->format('ymd') . '-' . Str::upper(Str::random(5)),
                'customer_profile_id' => $profile->id,
                'order_id' => $validated['order_id'] ?? null,
                'subject' => $validated['subject'],
                'category' => $validated['category'] ?? 'general',
                'priority' => $validated['priority'] ?? 'medium',
                'status' => 'open',
                'description' => $validated['description'],
            ]);
        });

        return redirect()->route('storefront.tickets.show', ['tenant' => $tenant, 'ticket' => $ticket])->with('success', 'Ticket created.');
    }

    public function show(Request $request, Tenant $tenant, Ticket $ticket, CustomerProfileService $profiles): View
    {
        $this->authorize('view', $ticket);
        $profile = $profiles->resolveForAccount($tenant, $request->user());
        abort_if((int) $ticket->customer_profile_id !== (int) $profile->id, 403);
        $ticket->load(['messages.user']);

        return view('storefront.tickets.show', compact('tenant', 'ticket'));
    }
}
