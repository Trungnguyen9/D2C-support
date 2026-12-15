<x-layouts.workspace title="Staff">
    <h1 class="text-xl font-semibold text-zinc-900">Team & Support Staff</h1>
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('workspace.staff.store') }}" class="bg-white border border-zinc-200 rounded-lg p-5 space-y-4 h-fit">
            @csrf
            <h2 class="text-sm font-semibold">Add Staff Member</h2>
            <div>
                <label class="block text-xs font-medium text-zinc-700">Full Name</label>
                <input type="text" name="name" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700">Email</label>
                <input type="email" name="email" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700">Password</label>
                <input type="password" name="password" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700">Role</label>
                <select name="role" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    <option value="support_staff">Support Staff</option>
                    <option value="tenant_admin">Tenant Admin</option>
                </select>
            </div>
            <button type="submit" class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white">Create Account</button>
        </form>
        <div class="lg:col-span-2 bg-white border border-zinc-200 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                    <tr>
                        <th class="px-5 py-3 font-medium">Name</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Role</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($memberships as $m)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $m->user->name }}</td>
                            <td class="px-5 py-3 text-zinc-600">{{ $m->user->email }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $m->role }}</td>
                            <td class="px-5 py-3"><x-ui.badge :status="$m->is_active ? 'active' : 'inactive'" /></td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST" action="{{ route('workspace.staff.toggle', $m) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="text-xs font-medium text-[#0F4C5C] hover:underline">{{ $m->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.workspace>

