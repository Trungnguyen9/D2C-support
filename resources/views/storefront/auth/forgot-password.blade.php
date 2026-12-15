<x-layouts.storefront :tenant="$tenant" title="Forgot password">
    <div class="max-w-md mx-auto rounded-lg border border-zinc-200 bg-white p-6">
        <h1 class="text-xl font-semibold">Reset password</h1>
        <x-ui.flash-alerts />
        <form method="POST" action="{{ route('storefront.password.email', $tenant) }}" class="mt-6 space-y-4">
            @csrf
            <div><label class="block text-sm font-medium">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <button class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-white">Request reset</button>
        </form>
    </div>
</x-layouts.storefront>
