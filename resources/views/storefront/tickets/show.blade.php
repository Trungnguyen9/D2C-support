<x-layouts.storefront :tenant="$tenant" title="{{ $ticket->ticket_number }}">
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="rounded-lg border border-zinc-200 bg-white p-5">
            <div class="flex justify-between gap-3"><h1 class="text-xl font-semibold">{{ $ticket->subject }}</h1><span class="text-sm text-zinc-500">{{ $ticket->status }}</span></div>
            <p class="mt-2 text-sm text-zinc-600">{{ $ticket->description }}</p>
        </div>
        <div class="space-y-3">
            @foreach ($ticket->messages as $message)
                @if (! $message->is_internal_note)
                    <div class="rounded-lg border border-zinc-200 bg-white p-4">
                        <div class="text-xs text-zinc-500">{{ $message->user?->name ?? 'Support' }} · {{ $message->created_at?->format('d/m/Y H:i') }}</div>
                        <p class="mt-2 text-sm">{{ $message->body }}</p>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</x-layouts.storefront>
