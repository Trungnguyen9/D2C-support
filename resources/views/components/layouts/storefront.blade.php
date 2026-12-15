@props(['tenant', 'title' => null])
<x-layouts.app :title="($title ? $title . ' — ' : '') . $tenant->name">
    <header class="bg-white border-b border-zinc-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('storefront.home', $tenant) }}" class="font-semibold text-base tracking-tight text-[#0F4C5C]">
                {{ $tenant->name }}
            </a>
            <nav class="flex items-center gap-5 text-sm">
                <a href="{{ route('storefront.home', $tenant) }}" class="text-zinc-700 hover:text-zinc-900">Catalog</a>
                @if (Route::has('storefront.orders.index'))
                    <a href="{{ route('storefront.orders.index', $tenant) }}" class="text-zinc-700 hover:text-zinc-900">My Orders</a>
                @endif
                @if (Route::has('storefront.chat.index'))
                    <a href="{{ route('storefront.chat.index', $tenant) }}" class="text-[#0F4C5C] font-medium hover:underline">Support Chat</a>
                @endif
                @if (Route::has('storefront.cart.index'))
                    <a href="{{ route('storefront.cart.index', $tenant) }}" class="px-3 py-1.5 rounded-md border border-zinc-200 hover:bg-zinc-50 text-zinc-800">Cart</a>
                @endif
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-zinc-500 hover:text-zinc-800">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-zinc-700 hover:text-zinc-900">Login</a>
                @endauth
            </nav>
        </div>
    </header>
    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
        <x-ui.flash-alerts />
        {{ $slot }}
    </main>
</x-layouts.app>

