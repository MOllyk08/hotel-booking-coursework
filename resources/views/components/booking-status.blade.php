@props(['booking'])
@php
    $classes = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'in_progress' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'completed' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    ][$booking->displayStatus()];
@endphp
<span {{ $attributes->merge(['class' => "badge ring-1 ring-inset $classes"]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>{{ $booking->statusLabel() }}
</span>
