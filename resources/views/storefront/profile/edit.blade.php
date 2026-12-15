<x-layouts.storefront :tenant="$tenant" title="My Profile">
    <div class="max-w-2xl mx-auto rounded-lg border border-zinc-200 bg-white p-6">
        <div class="flex items-center justify-between gap-4">
            <h1 class="text-xl font-semibold">My profile</h1>
            <a href="{{ route('storefront.home', $tenant) }}" onclick="if (window.history.length > 1) { window.history.back(); return false; }" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">← Back</a>
        </div>
        <x-ui.flash-alerts />
        <form method="POST" action="{{ route('storefront.profile.update', $tenant) }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium">Name</label><input name="name" value="{{ old('name', $account->name) }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
                <div><label class="block text-sm font-medium">Email</label><input name="email" type="email" value="{{ old('email', $account->email) }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
                <div><label class="block text-sm font-medium">Phone</label><input name="phone" value="{{ old('phone', $profile->phone) }}" class="mt-1 w-full rounded-md border px-3 py-2"></div>
                <div><label class="block text-sm font-medium">Default address</label><input name="default_address" value="{{ old('default_address', $profile->default_address) }}" class="mt-1 w-full rounded-md border px-3 py-2"></div>
            </div>
            <div><label class="block text-sm font-medium">Notes</label><textarea name="notes" rows="3" class="mt-1 w-full rounded-md border px-3 py-2">{{ old('notes', $profile->notes) }}</textarea></div>
            <fieldset class="border-t pt-5">
                <legend class="text-sm font-semibold">Change password</legend>
                <div class="mt-3 grid sm:grid-cols-3 gap-4">
                    <div><label class="block text-sm">Current password</label><input name="current_password" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div>
                    <div><label class="block text-sm">New password</label><input name="password" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div>
                    <div><label class="block text-sm">Confirm password</label><input name="password_confirmation" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div>
                </div>
            </fieldset>
            <button class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white">Save profile</button>
        </form>
    </div>
</x-layouts.storefront>
