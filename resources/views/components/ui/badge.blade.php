@props(['status'])

@php
$map = [
    'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'published' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'ai_active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'resolved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'waiting_human' => 'bg-amber-50 text-amber-800 border-amber-200',
    'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
    'high' => 'bg-amber-50 text-amber-800 border-amber-200',
    'open' => 'bg-amber-50 text-amber-800 border-amber-200',
    'human_active' => 'bg-sky-50 text-sky-700 border-sky-200',
    'confirmed' => 'bg-sky-50 text-sky-700 border-sky-200',
    'shipping' => 'bg-sky-50 text-sky-700 border-sky-200',
    'in_progress' => 'bg-sky-50 text-sky-700 border-sky-200',
    'processing' => 'bg-sky-50 text-sky-700 border-sky-200',
    'suspended' => 'bg-rose-50 text-rose-700 border-rose-200',
    'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
    'urgent' => 'bg-rose-50 text-rose-700 border-rose-200',
    'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
    'closed' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
    'draft' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
    'inactive' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
    'low' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
    'medium' => 'bg-zinc-100 text-zinc-700 border-zinc-200',
];
$classes = $map[$status] ?? 'bg-zinc-100 text-zinc-700 border-zinc-200';
$label = ucwords(str_replace('_', ' ', (string) $status));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {$classes}"]) }}>
    {{ $label }}
</span>

