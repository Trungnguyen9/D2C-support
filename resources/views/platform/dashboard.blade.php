<x-layouts.platform title="Dashboard">
    <h1 class="text-xl font-semibold text-zinc-900">Platform Overview</h1>
    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.kpi-card label="Total Tenants" :value="$stats['total_tenants']" />
        <x-ui.kpi-card label="Active Tenants" :value="$stats['active_tenants']" :meta="$stats['suspended_tenants'] . ' suspended'" />
        <x-ui.kpi-card label="Total Conversations" :value="$stats['total_conversations']" />
        <x-ui.kpi-card label="AI Tokens Used" :value="number_format($stats['total_tokens'])" />
    </div>
    <div class="mt-8 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-zinc-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-zinc-900">Recent Businesses</h2>
            <a href="{{ route('platform.tenants.index') }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">View all →</a>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Business</th>
                    <th class="px-5 py-3 font-medium">Slug</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($recentTenants as $tenant)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $tenant->name }}</td>
                        <td class="px-5 py-3 font-mono text-xs text-zinc-600">{{ $tenant->slug }}</td>
                        <td class="px-5 py-3"><x-ui.badge :status="$tenant->status" /></td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('platform.tenants.show', $tenant) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-6 text-center text-zinc-500">No businesses registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.platform>

