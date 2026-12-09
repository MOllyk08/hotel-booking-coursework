@extends('layouts.app')

@section('title', 'Бронювання готелів')

@section('content')
    {{-- Головний банер із пошуковою формою --}}
    <section class="relative isolate overflow-hidden bg-brand-950">
        <img src="{{ asset('images/hero.jpg') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-60">
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-brand-950/80 via-brand-950/55 to-brand-950/90"></div>
        <div class="container-page pt-16 pb-14 sm:pt-24 sm:pb-20">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-brand-100 ring-1 ring-white/20 backdrop-blur">
                    <span class="size-2 animate-soft-pulse rounded-full bg-sun-400"></span>
                    {{ $stats['hotels'] }} {{ plural_uk($stats['hotels'], 'готель|готелі|готелів') }} · {{ $stats['cities'] }} {{ plural_uk($stats['cities'], 'місто|міста|міст') }} · {{ $stats['rooms'] }} {{ plural_uk($stats['rooms'], 'номер|номери|номерів') }}
                </span>
                <h1 class="mt-5 text-4xl leading-tight font-extrabold text-white sm:text-6xl">
                    Знайдіть <span class="text-sun-400">затишне</span> місце для наступної подорожі
                </h1>
                <p class="mt-5 max-w-2xl text-lg leading-8 text-brand-50/85">
                    «Затишно» — сервіс бронювання готелів. Порівнюйте пропозиції, перевіряйте вільні номери
                    на свої дати й керуйте бронюваннями в особистому кабінеті.
                </p>
            </div>

            <div class="mt-10 max-w-5xl">
                @include('partials.search-form')
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('hotels.index') }}" class="btn-accent btn-lg">Перейти до каталогу <x-icon name="arrow-right"/></a>
                @guest
                    <a href="{{ route('register') }}" class="btn btn-lg bg-white/10 text-white ring-1 ring-white/30 backdrop-blur hover:bg-white/20">Зареєструватися</a>
                    <a href="{{ route('login') }}" class="btn btn-lg text-white hover:bg-white/10">Увійти</a>
                @else
                    <a href="{{ route('account') }}" class="btn btn-lg bg-white/10 text-white ring-1 ring-white/30 backdrop-blur hover:bg-white/20">
                        <x-icon name="user"/>Особистий кабінет
                    </a>
                @endguest
            </div>
        </div>
    </section>

    {{-- Короткий опис сервісу --}}
    <section class="container-page -mt-px py-14">
        <div class="grid gap-5 md:grid-cols-3">
            @foreach ([
                ['search', 'Шукайте та фільтруйте', 'Пошук за назвою чи містом, фільтри за категорією, датами, кількістю гостей і зірок.'],
                ['shield', 'Бронюйте без накладок', 'Сервер перевіряє вільні номери на кожну ніч і не допускає подвійного бронювання.'],
                ['ticket', 'Керуйте в кабінеті', 'Усі ваші бронювання, статуси й вартість — в одному місці. Скасування в один клік.'],
            ] as [$icon, $title, $text])
                <div class="card flex gap-4 p-6">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-6"/></span>
                    <div>
                        <h3 class="font-bold">{{ $title }}</h3>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Актуальні готелі: опубліковані з майбутньою датою початку сезону --}}
    <section class="container-page py-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Актуальні пропозиції</p>
                <h2 class="section-title mt-2">Найближчі відкриття сезонів</h2>
                <p class="mt-2 text-slate-600">Готелі, що починають приймати гостей найближчим часом — бронюйте заздалегідь.</p>
            </div>
            <a href="{{ route('hotels.index') }}" class="btn-secondary">Усі готелі <x-icon name="arrow-right" class="size-4"/></a>
        </div>

        @if ($upcoming->isEmpty())
            <x-empty-state class="mt-8" icon="calendar" title="Нових сезонів поки немає" text="Перегляньте каталог — там є готелі, які вже працюють.">
                <a href="{{ route('hotels.index') }}" class="btn-primary">До каталогу</a>
            </x-empty-state>
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($upcoming as $hotel)
                    <x-hotel-card :hotel="$hotel" :free="$freeRooms[$hotel->id] ?? null"/>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Категорії --}}
    <section class="container-page py-16">
        <p class="eyebrow">Категорії</p>
        <h2 class="section-title mt-2">Оберіть свій формат відпочинку</h2>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @php $catIcons = ['city' => 'building', 'sea' => 'waves', 'mountains' => 'mountain', 'boutique' => 'sparkles', 'countryside' => 'paw']; @endphp
            @foreach ($categories as $category)
                <a href="{{ route('hotels.index', ['category' => $category->slug]) }}"
                   class="group card flex flex-col gap-3 p-5 transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lift">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-600 text-white transition group-hover:bg-sun-500 group-hover:text-slate-900">
                        <x-icon :name="$catIcons[$category->slug] ?? 'tag'" class="size-5"/>
                    </span>
                    <span class="font-bold text-slate-900">{{ $category->name }}</span>
                    <span class="text-sm text-slate-500">{{ $category->hotels_count }} {{ plural_uk($category->hotels_count, 'готель|готелі|готелів') }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Як це працює --}}
    <section class="bg-white py-16">
        <div class="container-page grid items-center gap-12 lg:grid-cols-2">
            <div>
                <p class="eyebrow">Як це працює</p>
                <h2 class="section-title mt-2">Три кроки до бронювання</h2>
                <ol class="mt-8 space-y-6">
                    @foreach ([
                        ['Знайдіть готель', 'Вкажіть місто, дати та кількість гостей — каталог покаже лише готелі з вільними номерами.'],
                        ['Оберіть номер', 'На сторінці готелю порівняйте типи номерів, ціну та доступність на кожну ніч.'],
                        ['Підтвердіть бронювання', 'Після входу система перевірить дати й місця та збереже бронювання в кабінеті.'],
                    ] as $i => [$title, $text])
                        <li class="flex gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 font-display text-lg font-extrabold text-brand-700 ring-1 ring-brand-200">{{ $i + 1 }}</span>
                            <div>
                                <h3 class="font-bold">{{ $title }}</h3>
                                <p class="mt-1 text-sm leading-6 text-slate-600">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="card overflow-hidden p-6">
                <p class="text-sm font-semibold text-slate-500">Популярні напрямки</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($cities as $city)
                        <a href="{{ route('hotels.index', ['q' => $city->city]) }}"
                           class="inline-flex items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800">
                            <x-icon name="map-pin" class="size-4 text-brand-600"/>{{ $city->city }}
                            <span class="rounded-full bg-slate-100 px-1.5 text-xs text-slate-500">{{ $city->total }}</span>
                        </a>
                    @endforeach
                </div>
                @guest
                    <div class="mt-8 rounded-2xl bg-gradient-to-br from-brand-600 to-brand-800 p-6 text-white">
                        <h3 class="text-xl font-bold text-white">Створіть обліковий запис</h3>
                        <p class="mt-1 text-sm text-brand-100">Реєстрація потрібна, щоб бронювати номери та переглядати історію бронювань.</p>
                        <div class="mt-4 flex gap-2">
                            <a href="{{ route('register') }}" class="btn-accent">Зареєструватися</a>
                            <a href="{{ route('login') }}" class="btn text-white ring-1 ring-white/40 hover:bg-white/10">Увійти</a>
                        </div>
                    </div>
                @endguest
            </div>
        </div>
    </section>
@endsection
