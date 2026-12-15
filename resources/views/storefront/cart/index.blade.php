<x-layouts.storefront :tenant="$tenant" title="Cart">
    <h1 class="text-xl font-semibold text-zinc-900">Your Cart</h1>
    @if ($items === [])
        <div class="mt-6 bg-white border border-zinc-200 rounded-lg p-8 text-center text-sm text-zinc-500">
            Your cart is empty. <a href="{{ route('storefront.home', $tenant) }}" class="text-[#0F4C5C] font-medium hover:underline">Browse products →</a>
        </div>
    @else
        <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                    <tr>
                        <th class="px-5 py-3 font-medium">Product</th>
                        <th class="px-5 py-3 font-medium">Price</th>
                        <th class="px-5 py-3 font-medium">Qty</th>
                        <th class="px-5 py-3 font-medium text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($items as $item)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ $item['product']->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $item['variant']->name }} · <span class="font-mono">{{ $item['variant']->sku }}</span></p>
                            </td>
                            <td class="px-5 py-3">{{ number_format($item['variant']->price, 0, ',', '.') }} ₫</td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('storefront.cart.update', $tenant) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="variant_id" value="{{ $item['variant']->id }}">
                                    <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="0" class="w-16 rounded border border-zinc-300 px-2 py-1 text-xs">
                                    <button type="submit" class="text-xs text-[#0F4C5C] hover:underline">Update</button>
                                </form>
                            </td>
                            <td class="px-5 py-3 text-right font-medium">{{ number_format($item['subtotal'], 0, ',', '.') }} ₫</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-5 py-4 bg-[#F8F7F4] border-t border-zinc-200 flex items-center justify-between">
                <p class="text-sm font-semibold">Total: {{ number_format($total, 0, ',', '.') }} ₫</p>
                <a href="{{ route('storefront.checkout.create', $tenant) }}" class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Proceed to COD Checkout →</a>
            </div>
        </div>
    @endif
</x-layouts.storefront>

