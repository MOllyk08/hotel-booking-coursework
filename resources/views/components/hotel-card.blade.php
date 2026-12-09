@props(['hotel', 'free' => null, 'query' => []])
{{-- Картка готелю в каталозі та на головній сторінці --}}
@php
    $url = route('hotels.show', ['hotel' => $hotel] + array_filter($query));
    $price = $hotel->priceFrom();
@endphp
<article {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card transition duration-300 hover:-translate-y-1 hover:shadow-lift']) }}>
    <a href="{{ $url }}" class="relative block aspect-[4/3] overflow-hidden bg-slate-100">
        <img src="{{ $hotel->imageUrl() }}" alt="{{ $hotel->title }}" loading="lazy"
             class="size-full object-cover transition duration-500 group-hover:scale-105">
        <div class="absolute inset-x-0 top-0 flex items-start justify-between p-3">
            <span class="badge max-w-[65%] truncate bg-white/90 whitespace-nowrap text-slate-700 shadow-sm backdrop-blur">
                <x-icon name="tag" class="size-3.5 text-brand-600"/>{{ $hotel->category->name }}
            </span>
            <span class="badge bg-slate-900/70 text-white backdrop-blur">
                <x-stars :count="$hotel->stars" size="size-3"/>
            </span>
        </div>
        @if (! is_null($free))
            <div class="absolute bottom-3 left-3">
                @if ($free > 0)
                    <span class="badge bg-emerald-500 text-white shadow-sm">Вільно {{ $free }} з {{ $hotel->capacity }}</span>
                @else
                    <span class="badge bg-rose-600 text-white shadow-sm">Місць немає</span>
                @endif
            </div>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
            <x-icon name="map-pin" class="size-4 text-brand-600"/>{{ $hotel->city }}
        </div>
        <h3 class="mt-1.5 text-lg font-bold leading-snug">
            <a href="{{ $url }}" class="hover:text-brand-700">{{ $hotel->title }}</a>
        </h3>
        <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600">{{ $hotel->short_description }}</p>

        <div class="mt-4 flex items-center gap-2 text-xs text-slate-500">
            <x-icon name="calendar" class="size-4"/>
            @if ($hotel->starts_at->isFuture())
                Сезон з {{ $hotel->starts_at->format('d.m.Y') }}
            @else
                Працює до {{ $hotel->ends_at->format('d.m.Y') }}
            @endif
        </div>

        <div class="mt-auto flex items-end justify-between gap-3 pt-5">
            <div>
                @if ($price)
                    <p class="text-xs text-slate-500">від</p>
                    <p class="font-display text-xl font-extrabold text-slate-900">@money($price)<span class="text-sm font-medium text-slate-500"> / ніч</span></p>
                @endif
            </div>
            <a href="{{ $url }}" class="btn-primary btn-sm">Детальніше <x-icon name="arrow-right" class="size-4"/></a>
        </div>
    </div>
</article>
