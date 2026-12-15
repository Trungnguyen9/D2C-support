<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Models\TenantMembership;
use App\Models\Ticket;
use App\Services\Support\TicketService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $query = Ticket::query()->with(['customerProfile', 'assignedStaff']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $tickets = $query->latest()->paginate(15)->withQueryString();
        $customers = CustomerProfile::query()->orderBy('full_name')->get();

        return view('workspace.tickets.index', compact('tickets', 'customers'));
    }

    public function store(Request $request, TicketService $service, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->id();
        $validated = $request->validate([
            'customer_profile_id' => ['required', Rule::exists('customer_profiles', 'id')->where('tenant_id', $tenantId)],
            'conversation_id' => ['nullable', Rule::exists('conversations', 'id')->where('tenant_id', $tenantId)],
            'order_id' => ['nullable', Rule::exists('orders', 'id')->where('tenant_id', $tenantId)],
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:80'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'description' => ['required', 'string'],
        ]);

        $ticket = $service->create($validated, $request->user());

        return redirect()->route('workspace.tickets.show', $ticket)->with('success', "Ticket {$ticket->ticket_number} created.");
    }

    public function show(Ticket $ticket, TenantContext $context): View
    {
        $this->authorize('view', $ticket);
        $ticket->load(['customerProfile', 'conversation', 'order', 'assignedStaff', 'messages.user']);
        $staffMembers = TenantMembership::query()
            ->with('user')
            ->where('tenant_id', $context->id())
            ->where('is_active', true)
            ->get();

        return view('workspace.tickets.show', compact('ticket', 'staffMembers'));
    }

    public function updateStatus(Request $request, Ticket $ticket, TenantContext $context): RedirectResponse
    {
        $this->authorize('update', $ticket);
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'assigned_staff_id' => [
                'nullable',
                'integer',
                Rule::exists('tenant_user_memberships', 'user_id')->where(function ($query) use ($context) {
                    $query->where('tenant_id', $context->id())
                        ->where('is_active', true);
                }),
            ],
        ]);

        $ticket->update([
            'status' => $validated['status'],
            'assigned_staff_id' => $validated['assigned_staff_id'] ?? $ticket->assigned_staff_id,
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? now() : null,
        ]);

        return back()->with('success', 'Ticket updated.');
    }

    public function addMessage(Request $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $this->authorize('update', $ticket);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
            'is_internal_note' => ['nullable', 'boolean'],
        ]);

        $service->addMessage($ticket, $request->user(), $validated['body'], (bool) ($validated['is_internal_note'] ?? false));

        return back()->with('success', 'Message added to ticket.');
    }
}

