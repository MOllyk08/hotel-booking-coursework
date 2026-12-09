<footer class="mt-20 bg-brand-950 text-slate-300">
    <div class="container-page grid gap-10 py-14 md:grid-cols-4">
        <div class="md:col-span-2">
            <x-logo dark/>
            <p class="mt-4 max-w-sm text-sm leading-6 text-slate-400">
                Сервіс пошуку та бронювання готелів: каталог з фільтрами, перевірка вільних номерів
                на обрані дати та керування бронюваннями в особистому кабінеті.
            </p>
            <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1 text-xs text-slate-400 ring-1 ring-white/10">
                <x-icon name="info" class="size-4"/>Навчальний проєкт: готелі та бронювання є демонстраційними
            </p>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Навігація</h4>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-white">Головна</a></li>
                <li><a href="{{ route('hotels.index') }}" class="hover:text-white">Каталог готелів</a></li>
                @auth
                    <li><a href="{{ route('account') }}" class="hover:text-white">Особистий кабінет</a></li>
                @else
                    <li><a href="{{ route('register') }}" class="hover:text-white">Реєстрація</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-white">Вхід</a></li>
                @endauth
            </ul>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Категорії</h4>
            <ul class="mt-4 space-y-2.5 text-sm">
                @foreach (\App\Models\Category::orderBy('name')->take(5)->get() as $footerCategory)
                    <li><a href="{{ route('hotels.index', ['category' => $footerCategory->slug]) }}" class="hover:text-white">{{ $footerCategory->name }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-page flex flex-col gap-2 py-5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ date('Y') }} Затишно. Курсова робота «Розроблення WEB-застосунку — сервісу бронювання готелів».</p>
            <p>Laravel · Blade · Tailwind CSS · MariaDB</p>
        </div>
    </div>
</footer>
