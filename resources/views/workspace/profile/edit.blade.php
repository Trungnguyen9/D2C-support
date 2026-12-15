<x-layouts.app title="My Profile">
    <div class="max-w-2xl mx-auto rounded-lg border border-zinc-200 bg-white p-6">
        <h1 class="text-xl font-semibold">Workspace profile</h1>
        <x-ui.flash-alerts />
        @if ($memberships->count() > 1)
            <form method="POST" action="{{ route('workspace.switch-tenant') }}" class="mt-4 flex items-end gap-3">
                @csrf
                <div><label class="block text-sm font-medium">Active shop</label><select name="tenant_id" class="mt-1 rounded-md border px-3 py-2">@foreach ($memberships as $membership)<option value="{{ $membership->tenant_id }}" @selected(session('active_tenant_id') == $membership->tenant_id)>{{ $membership->tenant->name }}</option>@endforeach</select></div>
                <button class="rounded-md border px-3 py-2 text-sm">Switch</button>
            </form>
        @endif
        <form method="POST" action="{{ route('workspace.profile.update') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')
            <div><label class="block text-sm font-medium">Name</label><input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <div><label class="block text-sm font-medium">Email</label><input name="email" type="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded-md border px-3 py-2"></div>
            <div class="grid sm:grid-cols-3 gap-4"><div><label class="block text-sm">Current password</label><input name="current_password" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div><div><label class="block text-sm">New password</label><input name="password" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div><div><label class="block text-sm">Confirm password</label><input name="password_confirmation" type="password" class="mt-1 w-full rounded-md border px-3 py-2"></div></div>
            <button class="rounded-md bg-[#0F4C5C] px-4 py-2 text-sm text-white">Save profile</button>
        </form>
    </div>
</x-layouts.app>
