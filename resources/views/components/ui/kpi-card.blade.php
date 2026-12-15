@props(['label', 'value', 'meta' => null])

<div class="bg-white border border-zinc-200 rounded-lg p-5">
    <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">{{ $label }}</p>
    <p class="mt-2 text-2xl font-semibold text-zinc-900 tabular-nums">{{ $value }}</p>
    @if ($meta)
        <p class="mt-1 text-xs text-zinc-500">{{ $meta }}</p>
    @endif
</div>

