<x-layouts.storefront :tenant="$tenant" title="My Orders">
    <h1 class="text-xl font-semibold text-zinc-900">My Orders</h1>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Order #</th>
                    <th class="px-5 py-3 font-medium">Date</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs"><a href="{{ route('storefront.orders.show', [$tenant, $order]) }}" class="text-[#0F4C5C] hover:underline">{{ $order->order_number }}</a></td>
                        <td class="px-5 py-3 text-zinc-600">{{ $order->placed_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-5 py-3"><x-ui.badge :status="$order->status" /></td>
                        <td class="px-5 py-3 text-right font-medium">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-zinc-500">You have not placed any orders here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</x-layouts.storefront>

