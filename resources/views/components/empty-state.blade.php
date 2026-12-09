@props(['icon' => 'search', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-3xl border border-dashed border-slate-300 bg-white/60 px-6 py-14 text-center']) }}>
    <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-600">
        <x-icon :name="$icon" class="size-7"/>
    </span>
    <h3 class="mt-4 text-lg font-bold">{{ $title }}</h3>
    @if ($text)
        <p class="mt-1 max-w-md text-sm text-slate-500">{{ $text }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-5 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
    @endif
</div>
