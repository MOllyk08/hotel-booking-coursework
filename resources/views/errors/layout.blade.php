@extends('layouts.app')

@section('content')
    <div class="container-page flex flex-col items-center py-24 text-center">
        <p class="font-display text-7xl font-extrabold text-brand-600">@yield('code')</p>
        <h1 class="mt-4 text-3xl font-extrabold">@yield('heading')</h1>
        <p class="mt-3 max-w-lg text-slate-600">@yield('text')</p>
        <div class="mt-8 flex gap-3">
            <a href="{{ route('home') }}" class="btn-primary"><x-icon name="home" class="size-4"/>На головну</a>
            <a href="{{ route('hotels.index') }}" class="btn-secondary">Каталог готелів</a>
        </div>
    </div>
@endsection
