<!DOCTYPE html>
<html lang="uk" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') — Адмін-панель {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100">
@php
    $nav = [
        ['admin.dashboard', 'Огляд', 'grid', 'admin.dashboard'],
        ['admin.hotels.index', 'Готелі', 'building', 'admin.hotels.*'],
        ['admin.hotels.create', 'Додати готель', 'plus', '__none__'],
        ['admin.categories.index', 'Категорії', 'tag', 'admin.categories.*'],
        ['admin.bookings.index', 'Бронювання', 'ticket', 'admin.bookings.*'],
        ['admin.users.index', 'Користувачі', 'users', 'admin.users.*'],
        ['admin.statistics', 'Статистика', 'chart', 'admin.statistics'],
    ];
@endphp
<div class="min-h-full lg:grid lg:grid-cols-[264px_1fr]">
    {{-- Бічна панель --}}
    <aside id="admin-sidebar"
           class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-950 max-lg:hidden lg:static lg:w-auto">
        <div class="flex h-full flex-col overflow-y-auto px-4 py-6 lg:sticky lg:top-0 lg:h-screen">
            <a href="{{ route('admin.dashboard') }}" class="px-2"><x-logo dark/></a>
            <p class="mt-2 px-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Адміністративна панель</p>

            <nav class="mt-8 space-y-1">
                @foreach ($nav as [$route, $label, $icon, $pattern])
                    <a href="{{ route($route) }}"
                       class="admin-nav-link {{ request()->routeIs($pattern) && ! request()->routeIs('admin.hotels.create') ? 'is-active' : '' }} {{ $route === 'admin.hotels.create' && request()->routeIs('admin.hotels.create') ? 'is-active' : '' }}">
                        <x-icon :name="$icon" class="size-5"/>{{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto space-y-1 border-t border-white/10 pt-4">
                <a href="{{ route('home') }}" class="admin-nav-link"><x-icon name="external" class="size-5"/>Перейти на сайт</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="admin-nav-link w-full text-rose-300 hover:text-rose-200"><x-icon name="logout" class="size-5"/>Вийти</button>
                </form>
                <div class="mt-3 flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5">
                    <span class="grid size-9 place-items-center rounded-lg bg-brand-500 font-bold text-white">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-slate-400">{{ auth()->user()->email }}</p>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-col">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="flex h-16 items-center gap-4 px-4 sm:px-8">
                <button type="button" class="icon-btn lg:hidden" data-sidebar-toggle aria-label="Меню"><x-icon name="menu"/></button>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-extrabold">@yield('heading')</h1>
                </div>
                @yield('actions')
            </div>
        </header>
        <main class="flex-1 px-4 py-8 sm:px-8">
            <x-flash class="mb-6"/>
            @if ($errors->any() && ! request()->routeIs('admin.hotels.create', 'admin.hotels.edit'))
                <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<x-confirm-modal/>
</body>
</html>
