<x-layouts.storefront :tenant="$tenant" title="Register">
    <div class="max-w-md mx-auto rounded-lg border border-zinc-200 bg-white p-6">
        <h1 class="text-xl font-semibold">Create an account</h1>
        <p class="mt-1 text-sm text-zinc-500">Account for {{ $tenant->name }} only.</p>
        <x-ui.flash-alerts />
        <form method="POST" action="{{ route('storefront.register.store', $tenant) }}" class="mt-6 space-y-4">
            @csrf
            <div><label class="block text-sm font-medium">Name</label><input name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <div><label class="block text-sm font-medium">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <div><label class="block text-sm font-medium">Password</label><input name="password" type="password" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <div><label class="block text-sm font-medium">Confirm password</label><input name="password_confirmation" type="password" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <button class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-white">Register</button>
        </form>
    </div>
</x-layouts.storefront>
