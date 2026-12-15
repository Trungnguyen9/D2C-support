<x-layouts.workspace title="Customers">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold text-zinc-900">Customers</h1>
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Name or phone..." class="rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-sm">
            <button type="submit" class="rounded-md bg-zinc-900 px-3 py-1.5 text-sm text-white">Search</button>
        </form>
    </div>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Name</th>
                    <th class="px-5 py-3 font-medium">Phone</th>
                    <th class="px-5 py-3 font-medium">Orders</th>
                    <th class="px-5 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($customers as $customer)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $customer->full_name }}</td>
                        <td class="px-5 py-3 text-zinc-600">{{ $customer->phone ?? '—' }}</td>
                        <td class="px-5 py-3">{{ $customer->orders_count }}</td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('workspace.customers.show', $customer) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">Profile</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-zinc-500">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</x-layouts.workspace>

