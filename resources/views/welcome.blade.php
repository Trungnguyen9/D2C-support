<x-layouts.app title="D2C AI Customer Support Platform">
    <div class="min-h-screen flex flex-col">
        <header class="bg-white border-b border-zinc-200">
            <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
                <span class="font-semibold text-base text-[#0F4C5C]">D2C Support SaaS</span>
                <div class="flex items-center gap-4 text-sm">
                    @auth
                        @if (auth()->user()->isSuperAdmin())
                            <a href="{{ route('platform.dashboard') }}" class="font-medium text-[#0F4C5C]">Platform Admin</a>
                        @elseif (auth()->user()->memberships()->where('is_active', true)->exists())
                            <a href="{{ route('workspace.dashboard') }}" class="font-medium text-[#0F4C5C]">Workspace</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit" class="text-zinc-600 hover:text-zinc-900">Logout</button></form>
                    @else
                        <a href="{{ route('login') }}" class="text-zinc-700 hover:text-zinc-900">Sign in</a>
                        <a href="{{ route('register.business') }}" class="rounded-md bg-[#0F4C5C] px-4 py-2 text-white font-medium hover:bg-[#0B3B47]">Start Business Workspace</a>
                    @endauth
                </div>
            </div>
        </header>
        <main class="flex-1 max-w-6xl mx-auto px-6 py-16">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0F4C5C]">Multi-Tenant D2C Support</p>
                <h1 class="mt-3 text-3xl sm:text-4xl font-semibold tracking-tight text-zinc-900">AI Customer Support grounded in your products, orders, and Knowledge Base.</h1>
                <p class="mt-4 text-base text-zinc-600">Each D2C brand gets an isolated storefront, catalog, COD order tracking, Knowledge Base RAG, and a 3-pane human handoff inbox.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register.business') }}" class="rounded-md bg-[#0F4C5C] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#0B3B47]">Register Your D2C Brand</a>
                    <a href="{{ route('register') }}" class="rounded-md border border-zinc-300 bg-white px-5 py-2.5 text-sm font-medium text-zinc-800 hover:bg-zinc-50">Customer Sign Up</a>
                </div>
            </div>
        </main>
    </div>
</x-layouts.app>
