@extends('layouts.admin')

@section('title', 'Бронювання')
@section('heading', 'Усі бронювання')

@section('content')
    <form method="GET" class="flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Користувач або email" class="input w-60">
        <select name="hotel" class="input w-64">
            <option value="">Усі готелі</option>
            @foreach ($hotels as $hotel)
                <option value="{{ $hotel->id }}" @selected($filters['hotel'] === $hotel->id)>{{ $hotel->title }}</option>
            @endforeach
        </select>
        <select name="status" class="input w-44">
            <option value="">Усі статуси</option>
            <option value="active" @selected($filters['status'] === 'active')>Активні</option>
            <option value="cancelled" @selected($filters['status'] === 'cancelled')>Скасовані</option>
        </select>
        <button class="btn-secondary"><x-icon name="sliders" class="size-4"/>Фільтрувати</button>
        <a href="{{ route('admin.bookings.index') }}" class="btn-ghost">Скинути</a>
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-clean">
                <thead><tr><th>Код</th><th>Користувач</th><th>Готель / номер</th><th>Дати</th><th class="text-right">Сума</th><th>Подано</th><th>Статус</th></tr></thead>
                <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td class="font-mono text-xs">{{ $booking->code() }}</td>
                        <td><p class="font-semibold text-slate-900">{{ $booking->user->name }}</p><p class="text-xs text-slate-500">{{ $booking->user->email }}</p></td>
                        <td><a href="{{ route('admin.hotels.bookings', $booking->hotel) }}" class="font-semibold hover:text-brand-700">{{ $booking->hotel->title }}</a><p class="text-xs text-slate-500">{{ $booking->room->name }}</p></td>
                        <td class="whitespace-nowrap">{{ $booking->check_in->format('d.m.Y') }} — {{ $booking->check_out->format('d.m.Y') }}</td>
                        <td class="text-right font-semibold whitespace-nowrap">@money($booking->total_price)</td>
                        <td class="text-xs whitespace-nowrap">{{ $booking->created_at->format('d.m.Y H:i') }}</td>
                        <td><x-booking-status :booking="$booking"/></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-500">Бронювань не знайдено.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $bookings->links() }}</div>
        @endif
    </div>
@endsection
