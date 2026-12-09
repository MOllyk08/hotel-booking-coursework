@extends('layouts.auth')

@section('title', 'Реєстрація')

@section('content')
    <h1 class="text-3xl font-extrabold">Створення облікового запису</h1>
    <p class="mt-2 text-slate-600">Уже зареєстровані? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Увійдіть</a></p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-5" novalidate>
        @csrf
        <div>
            <label for="name" class="label">Ім'я та прізвище</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="input @error('name') input-error @enderror" placeholder="Олена Коваленко">
            <x-field-error name="name"/>
        </div>
        <div>
            <label for="email" class="label">Електронна адреса</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                   class="input @error('email') input-error @enderror" placeholder="you@example.com">
            <x-field-error name="email"/>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="label">Пароль</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                       class="input @error('password') input-error @enderror">
            </div>
            <div>
                <label for="password_confirmation" class="label">Повтор пароля</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
            </div>
        </div>
        <x-field-error name="password"/>
        <p class="-mt-2 text-xs text-slate-500">Щонайменше 8 символів, літери та цифри.</p>
        <button type="submit" class="btn-primary btn-lg w-full"><x-icon name="user" class="size-5"/>Зареєструватися</button>
        <p class="text-center text-xs text-slate-500">Після реєстрації ви отримаєте роль «Користувач» і зможете бронювати номери.</p>
    </form>
@endsection
