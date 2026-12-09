<!DOCTYPE html>
<html lang="uk" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-white">
<div class="grid min-h-full lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-brand-950 lg:block">
        <img src="{{ asset('images/auth.jpg') }}" alt="" class="absolute inset-0 size-full object-cover opacity-50">
        <div class="absolute inset-0 bg-gradient-to-t from-brand-950 via-brand-950/40 to-brand-950/60"></div>
        <div class="relative flex h-full flex-col justify-between p-12">
            <a href="{{ route('home') }}"><x-logo dark/></a>
            <div class="max-w-md">
                <h2 class="text-3xl font-extrabold text-white">Бронюйте готелі без зайвих дзвінків</h2>
                <p class="mt-3 text-brand-100/90">Перевірка вільних номерів на кожну ніч, прозора вартість і всі ваші бронювання в одному кабінеті.</p>
                <ul class="mt-6 space-y-2 text-sm text-brand-50">
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="size-5 text-sun-400"/>Захист від подвійного бронювання</li>
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="size-5 text-sun-400"/>Скасування в особистому кабінеті</li>
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="size-5 text-sun-400"/>Каталог з пошуком і фільтрами</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="flex flex-col justify-center px-6 py-12 sm:px-12">
        <div class="mx-auto w-full max-w-md">
            <a href="{{ route('home') }}" class="mb-10 inline-block lg:hidden"><x-logo/></a>
            <x-flash class="mb-6"/>
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
