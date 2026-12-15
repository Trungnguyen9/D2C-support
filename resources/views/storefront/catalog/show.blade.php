<x-layouts.storefront :tenant="$tenant" :title="$product->name">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8" x-data="{ selectedId: {{ $product->variants->first()?->id ?? 'null' }}, variants: {{ Js::from($product->variants) }}, get current() { return this.variants.find(v => v.id == this.selectedId) || this.variants[0] || null; } }">
        <div class="aspect-square bg-[#F1EFEA] border border-zinc-200 rounded-lg flex items-center justify-center overflow-hidden">
            @if ($product->thumbnail_path)
                <img src="{{ asset('storage/' . $product->thumbnail_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
            @else
                <span class="text-sm text-zinc-400">Product Image</span>
            @endif
        </div>
        <div>
            <p class="text-xs uppercase tracking-wider text-zinc-500">{{ $product->category?->name ?? 'Product' }}</p>
            <h1 class="mt-1 text-2xl font-semibold text-zinc-900">{{ $product->name }}</h1>
            @if ($product->short_description)
                <p class="mt-2 text-sm text-zinc-600">{{ $product->short_description }}</p>
            @endif

            <div class="mt-5 p-4 bg-white border border-zinc-200 rounded-lg">
                <p class="text-2xl font-semibold text-[#0F4C5C]" x-text="current ? new Intl.NumberFormat('vi-VN').format(current.price) + ' ₫' : 'N/A'"></p>
                <p class="mt-1 text-xs text-zinc-500" x-text="current ? ('SKU: ' + current.sku + ' · In stock: ' + current.stock_qty) : ''"></p>

                @if ($product->variants->isNotEmpty())
                    <div class="mt-4">
                        <label class="block text-xs font-medium text-zinc-700 mb-2">Variant</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($product->variants as $variant)
                                <button type="button" @click="selectedId = {{ $variant->id }}"
                                    :class="selectedId == {{ $variant->id }} ? 'border-[#0F4C5C] bg-[#E6F0F2] text-[#0F4C5C]' : 'border-zinc-200 bg-white text-zinc-700'"
                                    class="px-3 py-1.5 rounded-md border text-xs font-medium">
                                    {{ $variant->name }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (Route::has('storefront.cart.add'))
                    <form method="POST" action="{{ route('storefront.cart.add', $tenant) }}" class="mt-5 flex gap-3">
                        @csrf
                        <input type="hidden" name="variant_id" :value="selectedId">
                        <input type="number" name="quantity" value="1" min="1" class="w-20 rounded-md border border-zinc-300 px-3 py-2 text-sm">
                        <button type="submit" class="flex-1 rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Add to Cart</button>
                    </form>
                @endif
            </div>

            @if ($product->description)
                <div class="mt-6 prose prose-sm text-zinc-700 whitespace-pre-line">{{ $product->description }}</div>
            @endif
        </div>
    </div>
</x-layouts.storefront>

