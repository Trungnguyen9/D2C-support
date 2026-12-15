<x-layouts.storefront :tenant="$tenant" title="Sign In">
    <div class="max-w-md mx-auto rounded-lg border border-zinc-200 bg-white p-6">
        <h1 class="text-xl font-semibold">Customer sign in</h1>
        <p class="mt-1 text-sm text-zinc-500">Sign in to {{ $tenant->name }}.</p>
        <x-ui.flash-alerts />
        <form method="POST" action="{{ route('storefront.login.store', $tenant) }}" class="mt-6 space-y-4">
            @csrf
            <div><label class="block text-sm font-medium">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <div><label class="block text-sm font-medium">Password</label><input name="password" type="password" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Remember me on this shop</label>
            <button class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-white">Sign in</button>
        </form>
        <div class="mt-4 flex justify-between text-sm"><a href="{{ route('storefront.register', $tenant) }}">Create account</a><a href="{{ route('storefront.password.request', $tenant) }}">Forgot password</a></div>
    </div>
</x-layouts.storefront>
