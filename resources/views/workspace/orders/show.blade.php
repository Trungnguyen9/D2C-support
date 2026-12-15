<x-layouts.workspace :title="'Order ' . $order->order_number">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold font-mono text-zinc-900">{{ $order->order_number }}</h1>
            <p class="text-xs text-zinc-500">Customer: {{ $order->customerProfile?->full_name }} · {{ $order->shipping_phone }}</p>
        </div>
        <x-ui.badge :status="$order->status" />
    </div>
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white border border-zinc-200 rounded-lg p-6">
            <h2 class="text-sm font-semibold mb-3">Items</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($order->items as $item)
                        <tr>
                            <td class="py-2.5">{{ $item->product_name }} ({{ $item->variant_name }}) <span class="font-mono text-xs text-zinc-500">{{ $item->sku }}</span></td>
                            <td class="py-2.5 text-right">× {{ $item->quantity }}</td>
                            <td class="py-2.5 text-right font-medium">{{ number_format($item->subtotal, 0, ',', '.') }} ₫</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4 pt-4 border-t border-zinc-200 flex justify-between font-semibold">
                <span>Total (COD)</span>
                <span>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</span>
            </div>
        </div>
        <div class="bg-white border border-zinc-200 rounded-lg p-6 h-fit space-y-4">
            <h2 class="text-sm font-semibold">Shipping & Status</h2>
            <p class="text-xs text-zinc-600">{{ $order->shipping_name }}<br>{{ $order->shipping_phone }}<br>{{ $order->shipping_address }}</p>
            @if ($allowedTransitions !== [])
                <form method="POST" action="{{ route('workspace.orders.status', $order) }}" class="pt-3 border-t border-zinc-200 flex gap-2">
                    @csrf @method('PATCH')
                    <select name="status" class="flex-1 rounded-md border border-zinc-300 px-2 py-1.5 text-sm">
                        @foreach ($allowedTransitions as $next)
                            <option value="{{ $next }}">{{ ucfirst($next) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-md bg-[#0F4C5C] px-3 py-1.5 text-sm text-white">Update</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.workspace>

