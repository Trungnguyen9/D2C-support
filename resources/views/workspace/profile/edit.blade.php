<x-layouts.app title="My Profile">
    <div class="max-w-2xl mx-auto rounded-lg border border-zinc-200 bg-white p-6">
        <div class="flex items-center justify-between gap-4">
            <h1 class="text-xl font-semibold">Workspace profile</h1>
            <a href="{{ route('workspace.dashboard') }}" onclick="if (window.history.length > 1) { window.history.back(); return false; }" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">← Back</a>
        </div>
        <x-ui.flash-alerts />
        <form method="POST" action="{{ route('workspace.profile.update') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')
            <div><label class="block text-sm font-medium">Name</label><input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <div><label class="block text-sm font-medium">Account email</label><input type="email" value="{{ $user->email }}" readonly class="mt-1 w-full rounded-md border bg-zinc-50 px-3 py-2 text-zinc-600"></div>
            <div class="grid sm:grid-cols-3 gap-4"><div><label class="block text-sm">Current password</label><input name="current_password" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div><div><label class="block text-sm">New password</label><input name="password" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div><div><label class="block text-sm">Confirm password</label><input name="password_confirmation" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div></div>
            <button class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm text-white">Save profile</button>
        </form>
    </div>
</x-layouts.app>
