<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAiReplyJob;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tenant;
use App\Services\AI\HumanHandoffService;
use App\Services\Customer\CustomerProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request, Tenant $tenant, CustomerProfileService $profiles): View
    {
        $profile = $profiles->resolveForAccount($tenant, $request->user());
        $conversations = Conversation::query()
            ->where('customer_profile_id', $profile->id)
            ->latest('last_message_at')
            ->get();

        $activeId = $request->query('conversation');
        $activeConversation = $activeId
            ? $conversations->firstWhere('id', (int) $activeId)
            : $conversations->first();

        $messages = $activeConversation
            ? $activeConversation->messages()->get()
            : collect();

        return view('storefront.chat.index', compact('tenant', 'conversations', 'activeConversation', 'messages'));
    }

    public function store(Request $request, Tenant $tenant, CustomerProfileService $profiles): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:200'],
        ]);

        $profile = $profiles->resolveForAccount($tenant, $request->user());

        $conversation = Conversation::create([
            'tenant_id' => $tenant->id,
            'customer_profile_id' => $profile->id,
            'subject' => $validated['subject'] ?? 'Customer Support',
            'status' => 'ai_active',
            'last_message_at' => now(),
        ]);

        return redirect()->route('storefront.chat.index', ['tenant' => $tenant, 'conversation' => $conversation->id]);
    }

    public function messages(Request $request, Tenant $tenant, Conversation $conversation): JsonResponse
    {
        $this->authorizeForUser($request->user(), 'view', $conversation);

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

    public function sendMessage(Request $request, Tenant $tenant, Conversation $conversation): JsonResponse
    {
        $this->authorizeForUser($request->user(), 'sendMessage', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
        ]);

        $message = Message::create([
            'tenant_id' => $tenant->id,
            'conversation_id' => $conversation->id,
            'sender_type' => 'customer',
            'sender_customer_account_id' => $request->user()->id,
            'body' => $validated['body'],
            'created_at' => now(),
        ]);

        $conversation->update(['last_message_at' => now()]);

        if ($conversation->status === 'ai_active') {
            ProcessAiReplyJob::dispatchSync($tenant->id, $conversation->id, $message->id);
        }

        return response()->json(['ok' => true, 'message_id' => $message->id]);
    }

    public function requestHuman(Request $request, Tenant $tenant, Conversation $conversation, HumanHandoffService $handoff): RedirectResponse
    {
        $this->authorizeForUser($request->user(), 'sendMessage', $conversation);
        $handoff->escalate($conversation, 'Customer clicked Request Human Staff.');

        return back()->with('success', 'Your conversation has been transferred to our support team.');
    }
}

