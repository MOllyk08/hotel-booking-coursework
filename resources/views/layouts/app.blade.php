<!DOCTYPE html>
<html lang="uk" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Затишно — сервіс пошуку та бронювання готелів в Україні.">
    <title>@hasSection('title')@yield('title') — @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full flex-col">
    @include('partials.header')

    @if (session('success') || session('error'))
        <div class="container-page pt-5">
            <x-flash/>
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    @include('partials.footer')
    <x-confirm-modal/>
</body>
</html>
