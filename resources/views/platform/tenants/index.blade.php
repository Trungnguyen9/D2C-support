<x-layouts.platform title="Tenants">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold text-zinc-900">Registered Businesses</h1>
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or slug..." class="rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-sm">
            <button type="submit" class="rounded-md bg-zinc-900 px-3 py-1.5 text-sm text-white">Search</button>
        </form>
    </div>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Business</th>
                    <th class="px-5 py-3 font-medium">Slug</th>
                    <th class="px-5 py-3 font-medium">Staff</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @foreach ($tenants as $tenant)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $tenant->name }}</td>
                        <td class="px-5 py-3 font-mono text-xs text-zinc-600">{{ $tenant->slug }}</td>
                        <td class="px-5 py-3">{{ $tenant->memberships_count }}</td>
                        <td class="px-5 py-3"><x-ui.badge :status="$tenant->status" /></td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('platform.tenants.show', $tenant) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">Details</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $tenants->links() }}</div>
</x-layouts.platform>

