@extends('layouts.admin')

@section('title', 'Огляд')
@section('heading', 'Огляд системи')
@section('actions')
    <a href="{{ route('admin.hotels.create') }}" class="btn-primary"><x-icon name="plus" class="size-4"/><span class="hidden sm:inline">Додати готель</span></a>
@endsection

@section('content')
    <div class="rounded-3xl bg-gradient-to-br from-brand-700 to-brand-900 p-6 text-white sm:p-8">
        <p class="text-sm font-semibold text-brand-200">Вітаємо, {{ auth()->user()->name }}!</p>
        <h2 class="mt-1 text-2xl font-extrabold text-white sm:text-3xl">Керування сервісом бронювання</h2>
        <p class="mt-2 max-w-2xl text-sm text-brand-100">Створюйте та публікуйте готелі, переглядайте бронювання користувачів і статистику роботи системи.</p>
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('admin.hotels.index') }}" class="btn bg-white text-brand-800 hover:bg-brand-50"><x-icon name="building" class="size-4"/>Готелі</a>
            <a href="{{ route('admin.statistics') }}" class="btn bg-white/10 text-white ring-1 ring-white/30 hover:bg-white/20"><x-icon name="chart" class="size-4"/>Статистика</a>
            <a href="{{ route('admin.bookings.index') }}" class="btn bg-white/10 text-white ring-1 ring-white/30 hover:bg-white/20"><x-icon name="ticket" class="size-4"/>Бронювання</a>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Готелів усього" :value="$counts['hotels']" icon="building" :hint="$counts['published'].' опубл. · '.$counts['drafts'].' чернеток · '.$counts['archived'].' в архіві'"/>
        <x-stat-card label="Опубліковано" :value="$counts['published']" icon="eye" tone="emerald" hint="Відображаються в каталозі"/>
        <x-stat-card label="Користувачів" :value="$counts['users']" icon="users" tone="violet" hint="Зареєстровані з роллю user"/>
        <x-stat-card label="Активних бронювань" :value="$counts['active']" icon="ticket" tone="amber" :hint="$counts['arrivals'].' заїздів протягом 7 днів'"/>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold">Останні бронювання</h2>
                <a href="{{ route('admin.bookings.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Усі</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table-clean">
                    <thead><tr><th>Код</th><th>Користувач</th><th>Готель</th><th>Дати</th><th>Статус</th></tr></thead>
                    <tbody>
                    @foreach ($latestBookings as $booking)
                        <tr>
                            <td class="font-mono text-xs">{{ $booking->code() }}</td>
                            <td><p class="font-semibold text-slate-900">{{ $booking->user->name }}</p><p class="text-xs text-slate-500">{{ $booking->user->email }}</p></td>
                            <td>{{ $booking->hotel->title }}</td>
                            <td class="whitespace-nowrap">{{ $booking->check_in->format('d.m') }}–{{ $booking->check_out->format('d.m.Y') }}</td>
                            <td><x-booking-status :booking="$booking"/></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card p-5">
            <h2 class="font-bold">Найближчі відкриття сезонів</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($upcomingHotels as $hotel)
                    <li class="flex items-center gap-3">
                        <img src="{{ $hotel->imageUrl() }}" alt="" class="size-12 rounded-xl object-cover">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.hotels.show', $hotel) }}" class="block truncate text-sm font-semibold hover:text-brand-700">{{ $hotel->title }}</a>
                            <p class="text-xs text-slate-500">{{ $hotel->city }} · з {{ $hotel->starts_at->format('d.m.Y') }}</p>
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Немає запланованих сезонів.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
