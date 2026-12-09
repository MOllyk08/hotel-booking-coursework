@extends('layouts.app')

@section('title', 'Каталог готелів')

@section('content')
    <section class="border-b border-slate-200/70 bg-white">
        <div class="container-page py-10">
            <nav class="text-sm text-slate-500"><a href="{{ route('home') }}" class="hover:text-brand-700">Головна</a> <span class="mx-1">/</span> Каталог</nav>
            <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-extrabold sm:text-4xl">Каталог готелів</h1>
                    <p class="mt-2 text-slate-600">
                        Знайдено <span class="font-semibold text-slate-900">{{ $hotels->total() }}</span>
                        {{ plural_uk($hotels->total(), 'готель|готелі|готелів') }}
                        @if ($filters['check_in'])
                            з вільними номерами на {{ \Illuminate\Support\Carbon::parse($filters['check_in'])->format('d.m') }}–{{ \Illuminate\Support\Carbon::parse($filters['check_out'])->format('d.m.Y') }}
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="container-page grid gap-8 py-10 lg:grid-cols-[300px_1fr]">
        {{-- Фільтри --}}
        <aside>
            <form method="GET" action="{{ route('hotels.index') }}" class="card sticky top-24 space-y-5 p-5" data-date-range>
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-base font-bold"><x-icon name="sliders" class="size-5 text-brand-600"/>Пошук і фільтри</h2>
                    @if ($hasFilters)
                        <a href="{{ route('hotels.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Скинути</a>
                    @endif
                </div>

                <div>
                    <label for="q" class="label">Назва або місто</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"/>
                        <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Напр., Львів" class="input pl-9">
                    </div>
                </div>

                <div>
                    <label for="category" class="label">Категорія</label>
                    <select id="category" name="category" class="input">
                        <option value="">Усі категорії</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="check_in" class="label">Заїзд</label>
                        <input id="check_in" type="date" name="check_in" data-check-in value="{{ $filters['check_in'] }}" min="{{ today()->toDateString() }}" class="input px-2.5">
                    </div>
                    <div>
                        <label for="check_out" class="label">Виїзд</label>
                        <input id="check_out" type="date" name="check_out" data-check-out value="{{ $filters['check_out'] }}" min="{{ today()->addDay()->toDateString() }}" class="input px-2.5">
                    </div>
                </div>
                @if ($dateError)
                    <p class="field-error -mt-3"><x-icon name="alert" class="size-3.5"/>{{ $dateError }}</p>
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="guests" class="label">Гостей</label>
                        <select id="guests" name="guests" class="input">
                            @for ($g = 1; $g <= 6; $g++)
                                <option value="{{ $g }}" @selected($filters['guests'] === $g)>{{ $g }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="stars" class="label">Зірок від</label>
                        <select id="stars" name="stars" class="input">
                            <option value="">Будь-яка</option>
                            @for ($s = 2; $s <= 5; $s++)
                                <option value="{{ $s }}" @selected($filters['stars'] === $s)>{{ $s }}★</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div>
                    <label for="price_max" class="label">Ціна за ніч до, ₴</label>
                    <input id="price_max" type="number" name="price_max" min="0" step="100" value="{{ $filters['price_max'] ?: '' }}" placeholder="Без обмежень" class="input">
                </div>

                <div>
                    <label for="sort" class="label">Сортування</label>
                    <select id="sort" name="sort" class="input">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="{{ route('hotels.index') }}" class="btn-secondary"><x-icon name="refresh" class="size-4"/>Скинути</a>
                    <button type="submit" class="btn-primary"><x-icon name="search" class="size-4"/>Знайти</button>
                </div>
            </form>
        </aside>

        {{-- Результати --}}
        <section>
            @if ($hotels->isEmpty())
                <x-empty-state title="Нічого не знайдено" text="Спробуйте змінити дати, категорію або пошуковий запит. Можливо, на обрані дати всі номери вже зайняті.">
                    <a href="{{ route('hotels.index') }}" class="btn-primary">Скинути фільтри</a>
                </x-empty-state>
            @else
                <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($hotels as $hotel)
                        <x-hotel-card :hotel="$hotel" :free="$freeRooms[$hotel->id] ?? null"
                                      :query="['check_in' => $filters['check_in'], 'check_out' => $filters['check_out'], 'guests' => $filters['guests'] > 1 ? $filters['guests'] : null]"/>
                    @endforeach
                </div>
                <div class="mt-10">{{ $hotels->links() }}</div>
            @endif
        </section>
    </div>
@endsection
