<x-layouts.workspace title="Tickets">
    <h1 class="text-xl font-semibold text-zinc-900">Support Tickets</h1>
    <div class="mt-6 bg-white border border-zinc-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1EFEA] text-left text-xs text-zinc-600">
                <tr>
                    <th class="px-5 py-3 font-medium">Ticket #</th>
                    <th class="px-5 py-3 font-medium">Subject</th>
                    <th class="px-5 py-3 font-medium">Customer</th>
                    <th class="px-5 py-3 font-medium">Priority</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($tickets as $ticket)
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs">{{ $ticket->ticket_number }}</td>
                        <td class="px-5 py-3 font-medium">{{ $ticket->subject }}</td>
                        <td class="px-5 py-3 text-zinc-600">{{ $ticket->customerProfile?->full_name }}</td>
                        <td class="px-5 py-3"><x-ui.badge :status="$ticket->priority" /></td>
                        <td class="px-5 py-3"><x-ui.badge :status="$ticket->status" /></td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('workspace.tickets.show', $ticket) }}" class="text-xs font-medium text-[#0F4C5C] hover:underline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-zinc-500">No tickets yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>
</x-layouts.workspace>

