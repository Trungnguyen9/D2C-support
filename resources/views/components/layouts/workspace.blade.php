@props(['title' => 'Workspace'])
@php
    $tenant = app(\App\Support\Tenancy\TenantContext::class)->getTenant();
    $membership = app(\App\Support\Tenancy\TenantContext::class)->getMembership();
@endphp
<x-layouts.app :title="$title . ' — ' . ($tenant?->name ?? 'Workspace')">
    <div class="min-h-screen flex">
        <aside class="w-60 bg-white border-r border-zinc-200 flex flex-col shrink-0">
            <div class="h-14 px-5 flex items-center justify-between border-b border-zinc-200">
                <span class="font-semibold text-sm truncate text-[#0F4C5C]">{{ $tenant?->name ?? 'Workspace' }}</span>
            </div>
            <nav class="flex-1 p-3 space-y-5 text-sm overflow-y-auto">
                <div class="space-y-1">
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Overview</p>
                    <a href="{{ route('workspace.dashboard') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.dashboard') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Dashboard</a>
                </div>
                <div class="space-y-1">
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Support</p>
                    @if (Route::has('workspace.inbox.index'))
                        <a href="{{ route('workspace.inbox.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.inbox.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Support Inbox</a>
                    @endif
                    @if (Route::has('workspace.tickets.index'))
                        <a href="{{ route('workspace.tickets.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.tickets.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Tickets</a>
                    @endif
                </div>
                <div class="space-y-1">
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Commerce</p>
                    <a href="{{ route('workspace.products.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.products.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Products</a>
                    @if ($membership?->isAdmin())
                        <a href="{{ route('workspace.categories.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.categories.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Categories</a>
                    @endif
                    @if (Route::has('workspace.orders.index'))
                        <a href="{{ route('workspace.orders.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.orders.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Orders</a>
                    @endif
                    @if (Route::has('workspace.customers.index'))
                        <a href="{{ route('workspace.customers.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.customers.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Customers</a>
                    @endif
                </div>
                @if ($membership?->isAdmin())
                    <div class="space-y-1">
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">AI & Team</p>
                        @if (Route::has('workspace.knowledge.index'))
                            <a href="{{ route('workspace.knowledge.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.knowledge.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Knowledge Base</a>
                        @endif
                        <a href="{{ route('workspace.ai-settings.edit') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.ai-settings.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">AI Settings</a>
                        <a href="{{ route('workspace.staff.index') }}" class="block px-3 py-1.5 rounded-md {{ request()->routeIs('workspace.staff.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Staff</a>
                    </div>
                @endif
            </nav>
            <div class="p-3 border-t border-zinc-200 text-xs text-zinc-500">
                @if ($tenant)
                    <a href="{{ route('storefront.home', $tenant) }}" target="_blank" class="block mb-2 text-[#0F4C5C] hover:underline">View Storefront →</a>
                @endif
                <p class="truncate font-medium text-zinc-800">{{ auth()->user()?->name }}</p>
                <a href="{{ route('workspace.profile.edit') }}" class="block mt-1 text-[#0F4C5C] hover:underline">Profile</a>
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button type="submit" class="text-rose-700 hover:underline">Log out</button>
                </form>
            </div>
        </aside>
        <main class="flex-1 p-6 lg:p-8 min-w-0">
            <x-ui.flash-alerts />
            {{ $slot }}
        </main>
    </div>
</x-layouts.app>

