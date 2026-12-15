@props(['title' => 'Platform Admin'])
<x-layouts.app :title="$title . ' — Platform'">
    <div class="min-h-screen flex">
        <aside class="w-60 bg-white border-r border-zinc-200 flex flex-col">
            <div class="h-14 px-5 flex items-center border-b border-zinc-200">
                <span class="font-semibold text-sm tracking-tight text-[#0F4C5C]">D2C Support · Platform</span>
            </div>
            <nav class="flex-1 p-3 space-y-1 text-sm">
                <a href="{{ route('platform.dashboard') }}" class="block px-3 py-2 rounded-md {{ request()->routeIs('platform.dashboard') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Dashboard</a>
                <a href="{{ route('platform.tenants.index') }}" class="block px-3 py-2 rounded-md {{ request()->routeIs('platform.tenants.*') ? 'bg-[#E6F0F2] text-[#0F4C5C] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">Tenants</a>
            </nav>
            <div class="p-3 border-t border-zinc-200 text-xs text-zinc-500">
                <p class="truncate font-medium text-zinc-800">{{ auth()->user()?->name }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="text-rose-700 hover:underline">Log out</button>
                </form>
            </div>
        </aside>
        <main class="flex-1 p-6 lg:p-8 max-w-7xl">
            <x-ui.flash-alerts />
            {{ $slot }}
        </main>
    </div>
</x-layouts.app>

