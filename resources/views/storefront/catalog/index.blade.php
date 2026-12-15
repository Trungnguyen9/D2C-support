<x-layouts.storefront :tenant="$tenant" title="Catalog">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900">{{ $tenant->name }}</h1>
            @if ($tenant->description)
                <p class="mt-1 text-sm text-zinc-600 max-w-2xl">{{ $tenant->description }}</p>
            @endif
        </div>
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products..." class="rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-sm">
            <button type="submit" class="rounded-md bg-[#0F4C5C] px-3 py-1.5 text-sm text-white">Search</button>
        </form>
    </div>

    @if ($categories->isNotEmpty())
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('storefront.home', $tenant) }}" class="px-3 py-1 rounded-md text-xs border {{ !request('category') ? 'bg-[#0F4C5C] text-white border-[#0F4C5C]' : 'bg-white text-zinc-700 border-zinc-200' }}">All</a>
            @foreach ($categories as $cat)
                <a href="{{ route('storefront.home', ['tenant' => $tenant, 'category' => $cat->slug]) }}" class="px-3 py-1 rounded-md text-xs border {{ request('category') === $cat->slug ? 'bg-[#0F4C5C] text-white border-[#0F4C5C]' : 'bg-white text-zinc-700 border-zinc-200' }}">{{ $cat->name }}</a>
            @endforeach
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @forelse ($products as $product)
            @php $minPrice = $product->variants->min('price'); @endphp
            <a href="{{ route('storefront.products.show', ['tenant' => $tenant, 'product' => $product]) }}" class="group bg-white border border-zinc-200 rounded-lg overflow-hidden hover:border-zinc-400 transition">
                <div class="aspect-square bg-[#F1EFEA] flex items-center justify-center text-zinc-400 text-xs">
                    @if ($product->thumbnail_path)
                        <img src="{{ asset('storage/' . $product->thumbnail_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    @else
                        No Image
                    @endif
                </div>
                <div class="p-4">
                    <p class="text-[11px] uppercase tracking-wider text-zinc-400">{{ $product->category?->name ?? 'Product' }}</p>
                    <h2 class="mt-1 font-medium text-sm text-zinc-900 group-hover:text-[#0F4C5C]">{{ $product->name }}</h2>
                    <p class="mt-2 text-sm font-semibold text-zinc-900">{{ $minPrice !== null ? number_format($minPrice, 0, ',', '.') . ' ₫' : 'Contact' }}</p>
                </div>
            </a>
        @empty
            <div class="col-span-full bg-white border border-zinc-200 rounded-lg p-10 text-center text-sm text-zinc-500">
                No products available yet.
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $products->links() }}</div>
</x-layouts.storefront>

