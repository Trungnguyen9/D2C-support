<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Ticket;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');
        $conversations = Conversation::query()
            ->with(['customerProfile', 'assignedStaff'])
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->latest('last_message_at')
            ->get();

        $activeId = $request->query('conversation');
        $activeConversation = $activeId
            ? $conversations->firstWhere('id', (int) $activeId)
            : $conversations->first();

        $messages = $activeConversation ? $activeConversation->messages()->get() : collect();
        $customerOrders = $activeConversation
            ? Order::query()->where('customer_profile_id', $activeConversation->customer_profile_id)->latest('placed_at')->limit(5)->get()
            : collect();
        $customerTickets = $activeConversation
            ? Ticket::query()->where('customer_profile_id', $activeConversation->customer_profile_id)->latest()->limit(5)->get()
            : collect();

        return view('workspace.inbox.index', compact(
            'conversations',
            'activeConversation',
            'messages',
            'customerOrders',
            'customerTickets',
            'statusFilter'
        ));
    }

    public function takeover(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('manageAsStaff', $conversation);

        $conversation->update([
            'status' => 'human_active',
            'assigned_staff_id' => $request->user()->id,
        ]);

        Message::create([
            'tenant_id' => $conversation->tenant_id,
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'body' => "{$request->user()->name} joined the conversation.",
            'created_at' => now(),
        ]);

        return back()->with('success', 'You have taken over this conversation.');
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('manageAsStaff', $conversation);

        $afterId = (int) $request->query('after_id', 0);
        $messages = $conversation->messages()
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'sender_type' => $m->sender_type,
                'body' => $m->body,
                'created_at' => $m->created_at?->format('H:i'),
            ]);

        return response()->json([
            'status' => $conversation->status,
            'messages' => $messages,
        ]);
    }

    public function sendMessage(Request $request, Conversation $conversation, TenantContext $context): JsonResponse
    {
        $this->authorize('manageAsStaff', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
        ]);

        $message = Message::create([
            'tenant_id' => $context->id(),
            'conversation_id' => $conversation->id,
            'sender_type' => 'staff',
            'sender_user_id' => $request->user()->id,
            'body' => $validated['body'],
            'created_at' => now(),
        ]);

        $conversation->update([
            'status' => 'human_active',
            'assigned_staff_id' => $conversation->assigned_staff_id ?? $request->user()->id,
            'last_message_at' => now(),
        ]);

        return response()->json(['ok' => true, 'message_id' => $message->id]);
    }

    public function close(Conversation $conversation): RedirectResponse
    {
        $this->authorize('manageAsStaff', $conversation);

        $conversation->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        return back()->with('success', 'Conversation closed.');
    }
}

