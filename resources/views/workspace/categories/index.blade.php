<x-layouts.workspace title="Categories">
    <h1 class="text-xl font-semibold text-zinc-900">Categories</h1>
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('workspace.categories.store') }}" class="bg-white border border-zinc-200 rounded-lg p-5 space-y-4 h-fit">
            @csrf
            <h2 class="text-sm font-semibold">Add Category</h2>
            <div>
                <label class="block text-xs font-medium text-zinc-700">Name</label>
                <input type="text" name="name" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700">Slug (optional)</label>
                <input type="text" name="slug" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm font-mono">
            </div>
            <button type="submit" class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white">Create</button>
        </form>
        <div class="lg:col-span-2 bg-white border border-zinc-200 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                    <tr>
                        <th class="px-5 py-3 font-medium">Name</th>
                        <th class="px-5 py-3 font-medium">Slug</th>
                        <th class="px-5 py-3 font-medium">Products</th>
                        <th class="px-5 py-3 font-medium text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $category->name }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-zinc-600">{{ $category->slug }}</td>
                            <td class="px-5 py-3">{{ $category->products_count }}</td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST" action="{{ route('workspace.categories.destroy', $category) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-700 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-zinc-500">No categories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.workspace>

