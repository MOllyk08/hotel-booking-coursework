@extends('layouts.app')

@section('title', 'Бронювання '.$booking->code())

@section('content')
    <div class="container-page max-w-4xl py-10">
        <a href="{{ route('account') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-brand-700"><x-icon name="arrow-left" class="size-4"/>До особистого кабінету</a>

        <div class="card mt-5 overflow-hidden">
            <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 p-6 {{ $booking->isCancelled() ? 'bg-rose-50/60' : 'bg-gradient-to-br from-emerald-50 to-white' }}">
                <span class="grid size-14 place-items-center rounded-2xl {{ $booking->isCancelled() ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600' }}">
                    <x-icon :name="$booking->isCancelled() ? 'x' : 'check-circle'" class="size-7"/>
                </span>
                <div class="flex-1">
                    <p class="text-sm font-semibold text-slate-500">Бронювання {{ $booking->code() }}</p>
                    <h1 class="text-2xl font-extrabold">{{ $booking->isCancelled() ? 'Бронювання скасовано' : 'Бронювання підтверджено' }}</h1>
                </div>
                <x-booking-status :booking="$booking" class="text-sm"/>
            </div>

            <div class="grid gap-8 p-6 md:grid-cols-[1fr_260px]">
                <div>
                    <div class="flex gap-4">
                        <img src="{{ $booking->hotel->imageUrl() }}" alt="" class="size-24 rounded-2xl object-cover">
                        <div>
                            <h2 class="text-xl font-bold"><a href="{{ route('hotels.show', $booking->hotel) }}" class="hover:text-brand-700">{{ $booking->hotel->title }}</a></h2>
                            <p class="mt-1 flex items-center gap-1 text-sm text-slate-500"><x-icon name="map-pin" class="size-4"/>{{ $booking->hotel->city }}, {{ $booking->hotel->address }}</p>
                            <x-stars :count="$booking->hotel->stars" class="mt-2"/>
                        </div>
                    </div>

                    <dl class="mt-8 grid gap-5 sm:grid-cols-2">
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold text-slate-500">Заїзд</dt>
                            <dd class="mt-1 font-bold">{{ $booking->check_in->translatedFormat('j F Y') }}</dd>
                            <dd class="text-xs text-slate-500">з {{ substr($booking->hotel->check_in_time, 0, 5) }}</dd>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold text-slate-500">Виїзд</dt>
                            <dd class="mt-1 font-bold">{{ $booking->check_out->translatedFormat('j F Y') }}</dd>
                            <dd class="text-xs text-slate-500">до {{ substr($booking->hotel->check_out_time, 0, 5) }}</dd>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold text-slate-500">Тип номера</dt>
                            <dd class="mt-1 font-bold">{{ $booking->room->name }}</dd>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold text-slate-500">Гості</dt>
                            <dd class="mt-1 font-bold">{{ $booking->guests }} {{ plural_uk($booking->guests, 'гість|гості|гостей') }}</dd>
                        </div>
                    </dl>

                    @if ($booking->comment)
                        <div class="mt-5 rounded-2xl border border-slate-200 p-4 text-sm">
                            <p class="text-xs font-semibold text-slate-500">Побажання</p>
                            <p class="mt-1 text-slate-700">{{ $booking->comment }}</p>
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 p-5">
                    <h3 class="font-bold">Вартість</h3>
                    <div class="mt-4 space-y-2 text-sm text-slate-600">
                        <div class="flex justify-between"><span>Ціна за ніч</span><span>@money($booking->price_per_night)</span></div>
                        <div class="flex justify-between"><span>Ночей</span><span>{{ $booking->nights }}</span></div>
                    </div>
                    <div class="mt-4 flex justify-between border-t border-slate-200 pt-4 text-lg font-extrabold"><span>Разом</span><span>@money($booking->total_price)</span></div>
                    <p class="mt-4 text-xs text-slate-500">Подано: {{ $booking->created_at->format('d.m.Y H:i') }}</p>
                    @if ($booking->cancelled_at)
                        <p class="text-xs text-rose-600">Скасовано: {{ $booking->cancelled_at->format('d.m.Y H:i') }}</p>
                    @endif

                    @if ($booking->canBeCancelled() && auth()->id() === $booking->user_id)
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="mt-5"
                              data-confirm="Номер стане доступним для інших гостей." data-confirm-title="Скасувати бронювання {{ $booking->code() }}?" data-confirm-button="Так, скасувати">
                            @csrf @method('PATCH')
                            <button class="btn-danger w-full"><x-icon name="x" class="size-4"/>Скасувати бронювання</button>
                        </form>
                    @elseif ($booking->isCancelled() && $booking->hotel->acceptsBookings())
                        <a href="{{ route('hotels.show', $booking->hotel) }}#booking" class="btn-primary mt-5 w-full">Забронювати знову</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
