<x-layouts.workspace :title="$product ? 'Edit Product' : 'New Product'">
    <h1 class="text-xl font-semibold text-zinc-900">{{ $product ? 'Edit Product' : 'Create Product' }}</h1>
    <form method="POST" enctype="multipart/form-data" action="{{ $product ? route('workspace.products.update', $product) : route('workspace.products.store') }}" class="mt-6 bg-white border border-zinc-200 rounded-lg p-6 space-y-5 max-w-3xl"
        x-data="{ variants: {{ Js::from($product?->variants?->map(fn ($v) => ['id' => $v->id, 'sku' => $v->sku, 'name' => $v->name, 'price' => $v->price, 'stock_qty' => $v->stock_qty])->values() ?? [['id' => null, 'sku' => '', 'name' => 'Default', 'price' => 0, 'stock_qty' => 10]]) }} }">
        @csrf
        @if ($product) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-zinc-700">Name</label>
                <input type="text" name="name" value="{{ old('name', $product?->name) }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-zinc-700">Category</label>
                <select name="category_id" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    <option value="">Uncategorized</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-zinc-700">Short Description</label>
            <input type="text" name="short_description" value="{{ old('short_description', $product?->short_description) }}" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-zinc-700">Description</label>
            <textarea name="description" rows="4" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">{{ old('description', $product?->description) }}</textarea>
        </div>
        <div class="flex items-center gap-6">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))>
                <span>Active on storefront</span>
            </label>
            <div>
                <label class="text-sm font-medium text-zinc-700">Thumbnail</label>
                <input type="file" name="thumbnail" accept="image/*" class="ml-2 text-xs">
            </div>
        </div>

        <div class="pt-4 border-t border-zinc-200">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-zinc-900">Variants</h2>
                <button type="button" @click="variants.push({id: null, sku: '', name: '', price: 0, stock_qty: 0})" class="text-xs font-medium text-[#0F4C5C] hover:underline">+ Add Variant</button>
            </div>
            <div class="space-y-3">
                <template x-for="(v, idx) in variants" :key="idx">
                    <div class="grid grid-cols-12 gap-2 items-center bg-[#F8F7F4] p-3 rounded-md border border-zinc-200">
                        <input type="hidden" :name="`variants[${idx}][id]`" :value="v.id">
                        <div class="col-span-3">
                            <input type="text" :name="`variants[${idx}][sku]`" x-model="v.sku" placeholder="SKU" required class="w-full rounded border border-zinc-300 bg-white px-2 py-1.5 text-xs font-mono">
                        </div>
                        <div class="col-span-4">
                            <input type="text" :name="`variants[${idx}][name]`" x-model="v.name" placeholder="Variant name" required class="w-full rounded border border-zinc-300 bg-white px-2 py-1.5 text-xs">
                        </div>
                        <div class="col-span-2">
                            <input type="number" step="0.01" min="0" :name="`variants[${idx}][price]`" x-model="v.price" placeholder="Price" required class="w-full rounded border border-zinc-300 bg-white px-2 py-1.5 text-xs">
                        </div>
                        <div class="col-span-2">
                            <input type="number" min="0" :name="`variants[${idx}][stock_qty]`" x-model="v.stock_qty" placeholder="Stock" required class="w-full rounded border border-zinc-300 bg-white px-2 py-1.5 text-xs">
                        </div>
                        <div class="col-span-1 text-right">
                            <button type="button" x-show="variants.length > 1" @click="variants.splice(idx, 1)" class="text-xs text-rose-600">✕</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <button type="submit" class="rounded-md bg-[#0F4C5C] px-5 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Save Product</button>
    </form>
</x-layouts.workspace>

