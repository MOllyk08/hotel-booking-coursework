@props(['status'])
@php
    $map = [
        'published' => ['Опубліковано', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'draft' => ['Чернетка', 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        'archived' => ['Архів', 'bg-amber-50 text-amber-700 ring-amber-600/20'],
    ];
    [$label, $classes] = $map[$status] ?? [$status, 'bg-slate-100 text-slate-600'];
@endphp
<span {{ $attributes->merge(['class' => "badge ring-1 ring-inset $classes"]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>{{ $label }}
</span>
