@extends('layouts.admin')

@section('title', 'Статистика')
@section('heading', 'Статистика')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Загальна кількість готелів" :value="$metrics['hotels_total']" icon="building"/>
        <x-stat-card label="Опубліковані готелі" :value="$metrics['hotels_published']" icon="eye" tone="emerald" :hint="'Номерів в опублікованих: '.$metrics['capacity']"/>
        <x-stat-card label="Зареєстровані користувачі" :value="$metrics['users_total']" icon="users" tone="violet"/>
        <x-stat-card label="Активні бронювання (заявки)" :value="$metrics['bookings_active']" icon="ticket" tone="sky" :hint="'Ночей заброньовано: '.$metrics['nights']"/>
        <x-stat-card label="Скасовані бронювання" :value="$metrics['bookings_cancelled']" icon="x" tone="rose" :hint="'Частка скасувань: '.$cancelRate.'%'"/>
        <x-stat-card label="Вартість активних бронювань" :value="number_format($metrics['revenue'], 0, ',', ' ').' ₴'" icon="wallet" tone="amber"/>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold">Топ-5 готелів за кількістю активних бронювань</h2>
            </div>
            @php $maxActive = max(1, (int) $topHotels->max('active_bookings_count')); @endphp
            <table class="table-clean">
                <thead><tr><th>#</th><th>Готель</th><th>Активних</th><th class="text-right">Сума</th></tr></thead>
                <tbody>
                @foreach ($topHotels as $i => $hotel)
                    <tr>
                        <td class="font-display text-lg font-extrabold text-slate-400">{{ $i + 1 }}</td>
                        <td>
                            <a href="{{ route('admin.hotels.bookings', $hotel) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $hotel->title }}</a>
                            <p class="text-xs text-slate-500">{{ $hotel->city }} · {{ $hotel->category->name }}</p>
                        </td>
                        <td class="w-48">
                            <div class="flex items-center gap-2">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-brand-500" style="width: {{ round($hotel->active_bookings_count * 100 / $maxActive) }}%"></div>
                                </div>
                                <span class="w-6 text-right font-bold">{{ $hotel->active_bookings_count }}</span>
                            </div>
                        </td>
                        <td class="text-right whitespace-nowrap">@money($hotel->active_revenue ?? 0)</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section class="card p-5">
            <h2 class="font-bold">Бронювання за місяцями</h2>
            <p class="text-xs text-slate-500">За датою подання заявки, останні 6 місяців</p>
            @php $maxMonth = max(1, $months->max('total')); @endphp
            <div class="mt-6 flex h-48 items-end gap-3">
                @foreach ($months as $month)
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <span class="text-xs font-bold text-slate-700">{{ $month['total'] }}</span>
                        <div class="w-full rounded-t-lg bg-gradient-to-t from-brand-600 to-brand-400" style="height: {{ max(4, round($month['total'] * 140 / $maxMonth)) }}px"></div>
                        <span class="text-[11px] text-slate-500">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold">Розподіл за категоріями</h2></div>
        <table class="table-clean">
            <thead><tr><th>Категорія</th><th class="text-center">Готелів</th><th class="text-center">Опубліковано</th><th class="text-center">Активних бронювань</th></tr></thead>
            <tbody>
            @foreach ($byCategory as $category)
                <tr>
                    <td class="font-semibold text-slate-900">{{ $category->name }}</td>
                    <td class="text-center">{{ $category->hotels_count }}</td>
                    <td class="text-center">{{ $category->published_count }}</td>
                    <td class="text-center font-semibold">{{ $category->active_bookings }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
@endsection
