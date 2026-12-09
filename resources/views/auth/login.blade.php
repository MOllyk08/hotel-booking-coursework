@extends('layouts.auth')

@section('title', 'Вхід')

@section('content')
    <h1 class="text-3xl font-extrabold">Вхід до облікового запису</h1>
    <p class="mt-2 text-slate-600">Ще не маєте облікового запису? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Зареєструйтеся</a></p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" novalidate>
        @csrf
        <div>
            <label for="email" class="label">Електронна адреса</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                   class="input @error('email') input-error @enderror" placeholder="you@example.com">
            <x-field-error name="email"/>
        </div>
        <div>
            <label for="password" class="label">Пароль</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="input @error('password') input-error @enderror" placeholder="••••••••">
            <x-field-error name="password"/>
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-brand-600"> Запам'ятати мене
        </label>
        <button type="submit" class="btn-primary btn-lg w-full"><x-icon name="login" class="size-5"/>Увійти</button>
    </form>

    @env('local')
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 text-xs text-slate-600">
            <p class="font-semibold text-slate-800">Демонстраційні облікові записи (лише в середовищі local)</p>
            <p class="mt-1">Адміністратор: <code>admin@zatyshno.test</code> / <code>Admin12345</code></p>
            <p>Користувач: <code>olena@zatyshno.test</code> / <code>User12345</code></p>
        </div>
    @endenv
@endsection
