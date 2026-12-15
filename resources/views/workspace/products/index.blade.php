<x-layouts.workspace title="Products">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold text-zinc-900">Products</h1>
        <a href="{{ route('workspace.products.create') }}" class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">+ New Product</a>
    </div>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Product</th>
                    <th class="px-5 py-3 font-medium">Category</th>
                    <th class="px-5 py-3 font-medium">Variants</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($products as $product)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $product->name }}</td>
                        <td class="px-5 py-3 text-zinc-600">{{ $product->category?->name ?? '—' }}</td>
                        <td class="px-5 py-3">{{ $product->variants->count() }} variants ({{ $product->variants->sum('stock_qty') }} in stock)</td>
                        <td class="px-5 py-3"><x-ui.badge :status="$product->is_active ? 'active' : 'inactive'" /></td>
                        <td class="px-5 py-3 text-right space-x-3">
                            <a href="{{ route('workspace.products.edit', $product) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-zinc-500">No products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
</x-layouts.workspace>

