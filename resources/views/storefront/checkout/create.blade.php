<x-layouts.storefront :tenant="$tenant" title="Checkout">
    <h1 class="text-xl font-semibold text-zinc-900">COD Checkout</h1>
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('storefront.checkout.store', $tenant) }}" class="lg:col-span-2 bg-white border border-zinc-200 rounded-lg p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-zinc-700">Recipient Name</label>
                <input type="text" name="shipping_name" value="{{ old('shipping_name', $profile->full_name) }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-700">Phone</label>
                <input type="text" name="shipping_phone" value="{{ old('shipping_phone', $profile->phone) }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-700">Shipping Address</label>
                <textarea name="shipping_address" rows="3" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">{{ old('shipping_address', $profile->default_address) }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-700">Note (optional)</label>
                <input type="text" name="customer_note" value="{{ old('customer_note') }}" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-md bg-[#0F4C5C] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#0B3B47]">Place Sample Order (COD)</button>
        </form>
        <div class="bg-white border border-zinc-200 rounded-lg p-6 h-fit">
            <h2 class="text-sm font-semibold text-zinc-900">Order Summary</h2>
            <div class="mt-4 space-y-2 text-sm">
                @foreach ($items as $item)
                    <div class="flex justify-between">
                        <span class="text-zinc-600">{{ $item['product']->name }} × {{ $item['quantity'] }}</span>
                        <span class="font-medium">{{ number_format($item['subtotal'], 0, ',', '.') }} ₫</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 pt-4 border-t border-zinc-200 flex justify-between font-semibold">
                <span>Total (COD)</span>
                <span class="text-[#0F4C5C]">{{ number_format($total, 0, ',', '.') }} ₫</span>
            </div>
        </div>
    </div>
</x-layouts.storefront>

