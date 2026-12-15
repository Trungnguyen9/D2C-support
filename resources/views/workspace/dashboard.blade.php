<x-layouts.workspace title="Dashboard">
    <h1 class="text-xl font-semibold text-zinc-900">Workspace Overview</h1>
    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.kpi-card label="Conversations" :value="$stats['totalConversations']" :meta="$stats['waitingHuman'] . ' waiting human'" />
        <x-ui.kpi-card label="AI Active" :value="$stats['aiActive']" />
        <x-ui.kpi-card label="Open Tickets" :value="$stats['openTickets']" :meta="$stats['resolvedTickets'] . ' resolved'" />
        <x-ui.kpi-card label="Orders / AI Tokens" :value="$stats['totalOrders']" :meta="number_format($stats['totalTokens']) . ' tokens'" />
    </div>
    <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border border-zinc-200 rounded-lg p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold">Escalated Conversations</h2>
                <a href="{{ route('workspace.inbox.index', ['status' => 'waiting_human']) }}" class="text-xs text-[#0F4C5C] hover:underline">Open Inbox →</a>
            </div>
            <div class="divide-y divide-zinc-200 text-sm">
                @forelse ($escalatedConversations as $conv)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="font-medium">{{ $conv->customerProfile?->full_name }}</p>
                            <p class="text-xs text-zinc-500">{{ $conv->handoff_reason }}</p>
                        </div>
                        <a href="{{ route('workspace.inbox.index', ['conversation' => $conv->id]) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">Take Over</a>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500 py-3">No conversations waiting for human staff.</p>
                @endforelse
            </div>
        </div>
        <div class="bg-white border border-zinc-200 rounded-lg p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold">Recent Orders</h2>
                <a href="{{ route('workspace.orders.index') }}" class="text-xs text-[#0F4C5C] hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-zinc-200 text-sm">
                @forelse ($recentOrders as $order)
                    <div class="py-2.5 flex items-center justify-between">
                        <a href="{{ route('workspace.orders.show', $order) }}" class="font-mono text-xs text-[#0F4C5C] hover:underline">{{ $order->order_number }}</a>
                        <x-ui.badge :status="$order->status" />
                        <span class="font-medium">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</span>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500 py-3">No orders placed yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.workspace>

