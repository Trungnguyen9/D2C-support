<x-layouts.platform :title="$tenant->name">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-zinc-900">{{ $tenant->name }}</h1>
            <p class="text-xs font-mono text-zinc-500">/t/{{ $tenant->slug }} · {{ $tenant->contact_email }}</p>
        </div>
        <x-ui.badge :status="$tenant->status" />
    </div>
    <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.kpi-card label="Conversations" :value="$usage['conversations']" />
        <x-ui.kpi-card label="AI Tokens" :value="number_format($usage['tokens'])" />
        <div class="bg-white border border-zinc-200 rounded-lg p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Status Control</p>
            <form method="POST" action="{{ route('platform.tenants.status', $tenant) }}" class="mt-3 flex gap-2">
                @csrf
                @method('PATCH')
                <select name="status" class="rounded-md border border-zinc-300 px-2 py-1.5 text-sm">
                    <option value="active" @selected($tenant->status === 'active')>Active</option>
                    <option value="suspended" @selected($tenant->status === 'suspended')>Suspended</option>
                    <option value="inactive" @selected($tenant->status === 'inactive')>Inactive</option>
                </select>
                <button type="submit" class="rounded-md bg-[#0F4C5C] px-3 py-1.5 text-sm font-medium text-white">Update</button>
            </form>
        </div>
    </div>
</x-layouts.platform>

