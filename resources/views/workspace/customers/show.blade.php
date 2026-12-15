<x-layouts.workspace :title="$customer->full_name">
    <h1 class="text-xl font-semibold text-zinc-900">{{ $customer->full_name }}</h1>
    <p class="text-xs text-zinc-500">{{ $customer->phone ?? 'No phone' }} · {{ $customer->default_address ?? 'No address' }}</p>
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border border-zinc-200 rounded-lg p-5">
            <h2 class="text-sm font-semibold mb-3">Order History</h2>
            <div class="divide-y divide-zinc-200 text-sm">
                @forelse ($customer->orders as $order)
                    <div class="py-2.5 flex items-center justify-between">
                        <a href="{{ route('workspace.orders.show', $order) }}" class="font-mono text-xs text-[#0F4C5C] hover:underline">{{ $order->order_number }}</a>
                        <x-ui.badge :status="$order->status" />
                        <span class="font-medium">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</span>
                    </div>
                @empty
                    <p class="text-zinc-500 text-xs">No orders yet.</p>
                @endforelse
            </div>
        </div>
        <div class="bg-white border border-zinc-200 rounded-lg p-5">
            <h2 class="text-sm font-semibold mb-3">Conversations</h2>
            <div class="divide-y divide-zinc-200 text-sm">
                @forelse ($customer->conversations as $conv)
                    <div class="py-2.5 flex items-center justify-between">
                        <span class="text-xs">{{ $conv->subject ?? 'Support Conversation #' . $conv->id }}</span>
                        <x-ui.badge :status="$conv->status" />
                    </div>
                @empty
                    <p class="text-zinc-500 text-xs">No conversations yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.workspace>

