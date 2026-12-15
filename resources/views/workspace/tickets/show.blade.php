<x-layouts.workspace :title="'Ticket ' . $ticket->ticket_number">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-zinc-900">{{ $ticket->subject }}</h1>
            <p class="text-xs font-mono text-zinc-500">{{ $ticket->ticket_number }} · Customer: {{ $ticket->customerProfile?->full_name }}</p>
        </div>
        <div class="flex gap-2">
            <x-ui.badge :status="$ticket->priority" />
            <x-ui.badge :status="$ticket->status" />
        </div>
    </div>
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white border border-zinc-200 rounded-lg p-5">
                <p class="text-sm whitespace-pre-line">{{ $ticket->description }}</p>
            </div>
            <div class="space-y-3">
                @foreach ($ticket->messages as $msg)
                    <div class="rounded-lg p-4 border {{ $msg->is_internal_note ? 'bg-amber-50 border-amber-200' : 'bg-white border-zinc-200' }}">
                        <p class="text-xs font-semibold text-zinc-700">{{ $msg->user?->name ?? 'Staff' }} {{ $msg->is_internal_note ? '(Internal Note)' : '' }}</p>
                        <p class="mt-1 text-sm whitespace-pre-line">{{ $msg->body }}</p>
                    </div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('workspace.tickets.messages', $ticket) }}" class="bg-white border border-zinc-200 rounded-lg p-4 space-y-3">
                @csrf
                <textarea name="body" rows="3" placeholder="Add reply or internal note..." required class="w-full rounded-md border border-zinc-300 px-3 py-2 text-sm"></textarea>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-xs text-zinc-600">
                        <input type="checkbox" name="is_internal_note" value="1">
                        <span>Internal note (staff only)</span>
                    </label>
                    <button type="submit" class="rounded-md bg-[#0F4C5C] px-4 py-1.5 text-sm font-medium text-white">Post</button>
                </div>
            </form>
        </div>
        <form method="POST" action="{{ route('workspace.tickets.status', $ticket) }}" class="bg-white border border-zinc-200 rounded-lg p-5 h-fit space-y-4">
            @csrf @method('PATCH')
            <h2 class="text-sm font-semibold">Manage Ticket</h2>
            <div>
                <label class="block text-xs font-medium text-zinc-600">Status</label>
                <select name="status" class="mt-1 w-full rounded-md border border-zinc-300 px-2 py-1.5 text-sm">
                    @foreach (['open', 'in_progress', 'resolved', 'closed'] as $s)
                        <option value="{{ $s }}" @selected($ticket->status === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white">Save Changes</button>
        </form>
    </div>
</x-layouts.workspace>

