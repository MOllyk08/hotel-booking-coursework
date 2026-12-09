@extends('layouts.admin')

@section('title', 'Бронювання — '.$hotel->title)
@section('heading', 'Заявки на готель «'.$hotel->title.'»')
@section('actions')
    <a href="{{ route('admin.hotels.show', $hotel) }}" class="btn-secondary"><x-icon name="arrow-left" class="size-4"/>До готелю</a>
@endsection

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex gap-1 rounded-2xl bg-white p-1 ring-1 ring-slate-200">
            @foreach (['' => ['Усі', $counts['all']], 'active' => ['Активні', $counts['active']], 'cancelled' => ['Скасовані', $counts['cancelled']]] as $key => [$label, $count])
                <a href="{{ route('admin.hotels.bookings', [$hotel] + array_filter(['status' => $key])) }}"
                   class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request('status', '') === $key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }} <span class="text-xs opacity-70">{{ $count }}</span></a>
            @endforeach
        </div>
        <p class="text-sm text-slate-500">Місткість: <strong class="text-slate-900">{{ $hotel->capacity }}</strong> номерів</p>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-clean">
                <thead><tr><th>Код</th><th>Користувач</th><th>Тип номера</th><th>Заїзд — виїзд</th><th class="text-center">Гостей</th><th class="text-right">Сума</th><th>Подано</th><th>Статус</th></tr></thead>
                <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td class="font-mono text-xs">{{ $booking->code() }}</td>
                        <td><p class="font-semibold text-slate-900">{{ $booking->user->name }}</p><p class="text-xs text-slate-500">{{ $booking->user->email }}</p></td>
                        <td>{{ $booking->room->name }}</td>
                        <td class="whitespace-nowrap">{{ $booking->check_in->format('d.m.Y') }} — {{ $booking->check_out->format('d.m.Y') }}<br><span class="text-xs text-slate-400">{{ $booking->nights }} {{ plural_uk($booking->nights, 'ніч|ночі|ночей') }}</span></td>
                        <td class="text-center">{{ $booking->guests }}</td>
                        <td class="text-right font-semibold whitespace-nowrap">@money($booking->total_price)</td>
                        <td class="text-xs whitespace-nowrap">{{ $booking->created_at->format('d.m.Y H:i') }}</td>
                        <td><x-booking-status :booking="$booking"/></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-12 text-center text-slate-500">На цей готель ще немає бронювань.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $bookings->links() }}</div>
        @endif
    </div>
@endsection
