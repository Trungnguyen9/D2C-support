<x-layouts.storefront :tenant="$tenant" title="My Tickets">
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-3">
            <h1 class="text-xl font-semibold">My tickets</h1>
            @forelse ($tickets as $ticket)
                <a href="{{ route('storefront.tickets.show', ['tenant' => $tenant, 'ticket' => $ticket]) }}" class="block rounded-lg border border-zinc-200 bg-white p-4 hover:border-zinc-300">
                    <div class="flex justify-between gap-3"><span class="font-medium">{{ $ticket->subject }}</span><span class="text-xs text-zinc-500">{{ $ticket->status }}</span></div>
                    <p class="mt-1 text-sm text-zinc-500">{{ $ticket->ticket_number }}</p>
                </a>
            @empty
                <p class="text-sm text-zinc-500">No tickets yet.</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('storefront.tickets.store', $tenant) }}" class="rounded-lg border border-zinc-200 bg-white p-5 space-y-3">
            @csrf
            <h2 class="font-semibold">Create ticket</h2>
            <input name="subject" placeholder="Subject" required class="w-full rounded-md border px-3 py-2">
            <select name="order_id" class="w-full rounded-md border px-3 py-2"><option value="">No related order</option>@foreach ($orders as $order)<option value="{{ $order->id }}">{{ $order->order_number }}</option>@endforeach</select>
            <textarea name="description" rows="5" placeholder="Describe the issue" required class="w-full rounded-md border px-3 py-2"></textarea>
            <button class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-sm text-white">Submit ticket</button>
        </form>
    </div>
</x-layouts.storefront>
