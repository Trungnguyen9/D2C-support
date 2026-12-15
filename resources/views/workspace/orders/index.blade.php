<x-layouts.workspace title="Orders">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold text-zinc-900">Orders</h1>
        <div class="flex gap-2 text-xs">
            @foreach (['' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'shipping' => 'Shipping', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $val => $label)
                <a href="{{ route('workspace.orders.index', $val ? ['status' => $val] : []) }}" class="px-3 py-1.5 rounded-md border {{ request('status', '') === $val ? 'bg-[#0F4C5C] text-white border-[#0F4C5C]' : 'bg-white text-zinc-700 border-zinc-200' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Order #</th>
                    <th class="px-5 py-3 font-medium">Customer</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Total</th>
                    <th class="px-5 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs">{{ $order->order_number }}</td>
                        <td class="px-5 py-3">{{ $order->customerProfile?->full_name }}</td>
                        <td class="px-5 py-3"><x-ui.badge :status="$order->status" /></td>
                        <td class="px-5 py-3 text-right font-medium">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('workspace.orders.show', $order) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-zinc-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</x-layouts.workspace>

