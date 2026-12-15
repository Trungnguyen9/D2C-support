<x-layouts.storefront :tenant="$tenant" :title="'Order ' . $order->order_number">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold font-mono text-zinc-900">{{ $order->order_number }}</h1>
            <p class="text-xs text-zinc-500">Placed {{ $order->placed_at?->format('Y-m-d H:i') }} · Payment: COD</p>
        </div>
        <x-ui.badge :status="$order->status" />
    </div>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg p-6">
        <p class="text-sm"><span class="text-zinc-500">Ship to:</span> {{ $order->shipping_name }} ({{ $order->shipping_phone }}) — {{ $order->shipping_address }}</p>
        <table class="mt-4 w-full text-sm border-t border-zinc-200">
            <tbody class="divide-y divide-zinc-200">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="py-3">{{ $item->product_name }} ({{ $item->variant_name }}) <span class="font-mono text-xs text-zinc-500">{{ $item->sku }}</span></td>
                        <td class="py-3 text-right">× {{ $item->quantity }}</td>
                        <td class="py-3 text-right font-medium">{{ number_format($item->subtotal, 0, ',', '.') }} ₫</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="pt-4 border-t border-zinc-200 flex justify-between font-semibold">
            <span>Total</span>
            <span class="text-[#0F4C5C]">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</span>
        </div>
    </div>
</x-layouts.storefront>

