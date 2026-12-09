{{-- Верхнє навігаційне меню публічної частини --}}
@php
    $links = [
        ['route' => 'home', 'label' => 'Головна', 'active' => request()->routeIs('home')],
        ['route' => 'hotels.index', 'label' => 'Каталог готелів', 'active' => request()->routeIs('hotels.*')],
    ];
    if (auth()->check()) {
        $links[] = ['route' => 'account', 'label' => 'Мої бронювання', 'active' => request()->routeIs('account', 'bookings.*')];
    }
@endphp
<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/85 backdrop-blur-lg">
    <nav class="container-page flex h-16 items-center justify-between gap-6" aria-label="Головне меню">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="Затишно — на головну"><x-logo/></a>

        <div class="hidden items-center gap-1 md:flex">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}"
                   class="rounded-xl px-3.5 py-2 text-sm font-semibold transition {{ $link['active'] ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach
        </div>

        <div class="hidden items-center gap-2 md:flex">
            @guest
                <a href="{{ route('login') }}" class="btn-ghost">Увійти</a>
                <a href="{{ route('register') }}" class="btn-primary">Зареєструватися</a>
            @else
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn-secondary btn-sm"><x-icon name="grid" class="size-4"/>Адмін-панель</a>
                @endif
                <div class="relative">
                    <button type="button" data-toggle="user-menu" aria-expanded="false"
                            class="flex items-center gap-2 rounded-xl py-1.5 pr-2 pl-1.5 transition hover:bg-slate-100">
                        <span class="grid size-8 place-items-center rounded-lg bg-brand-100 text-sm font-bold text-brand-800">
                            {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="max-w-36 truncate text-sm font-semibold text-slate-700">{{ auth()->user()->name }}</span>
                        <x-icon name="chevron-down" class="size-4 text-slate-400"/>
                    </button>
                    <div id="user-menu" data-dropdown hidden
                         class="absolute right-0 mt-2 w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-lift">
                        <div class="px-3 py-2">
                            <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        </div>
                        <div class="my-1 h-px bg-slate-100"></div>
                        <a href="{{ route('account') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            <x-icon name="user" class="size-4 text-slate-400"/>Особистий кабінет
                        </a>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="grid" class="size-4 text-slate-400"/>Адміністративна панель
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-rose-600 hover:bg-rose-50">
                                <x-icon name="logout" class="size-4"/>Вийти
                            </button>
                        </form>
                    </div>
                </div>
            @endguest
        </div>

        <button type="button" class="icon-btn md:hidden" data-toggle="mobile-menu" aria-label="Відкрити меню" aria-expanded="false">
            <x-icon name="menu"/>
        </button>
    </nav>

    {{-- Мобільне меню --}}
    <div id="mobile-menu" data-dropdown hidden class="border-t border-slate-200 bg-white md:hidden">
        <div class="container-page space-y-1 py-4">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold {{ $link['active'] ? 'bg-brand-50 text-brand-700' : 'text-slate-700' }}">{{ $link['label'] }}</a>
            @endforeach
            <div class="my-3 h-px bg-slate-100"></div>
            @guest
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('login') }}" class="btn-secondary">Увійти</a>
                    <a href="{{ route('register') }}" class="btn-primary">Реєстрація</a>
                </div>
            @else
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700">Адміністративна панель</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-rose-600">Вийти ({{ auth()->user()->name }})</button>
                </form>
            @endguest
        </div>
    </div>
</header>
