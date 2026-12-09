@extends('layouts.app')

@section('title', 'Особистий кабінет')

@section('content')
    <section class="border-b border-slate-200/70 bg-white">
        <div class="container-page flex flex-wrap items-center gap-5 py-10">
            <span class="grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 font-display text-2xl font-extrabold text-white shadow-sm">
                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
            </span>
            <div class="flex-1">
                <p class="eyebrow">Особистий кабінет</p>
                <h1 class="mt-1 text-3xl font-extrabold">{{ $user->name }}</h1>
            </div>
            <a href="{{ route('hotels.index') }}" class="btn-primary"><x-icon name="search" class="size-4"/>Знайти готель</a>
        </div>
    </section>

    <div class="container-page grid gap-8 py-10 lg:grid-cols-[320px_1fr]">
        <aside class="space-y-6">
            <div class="card p-6">
                <h2 class="text-base font-bold">Обліковий запис</h2>
                <dl class="mt-4 space-y-4 text-sm">
                    <div>
                        <dt class="text-slate-500">Ім'я</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Електронна адреса</dt>
                        <dd class="mt-0.5 font-semibold break-all text-slate-900">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Роль</dt>
                        <dd class="mt-1"><span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-600/20">{{ $user->roleLabel() }}</span></dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Зареєстровано</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $user->created_at->format('d.m.Y') }}</dd>
                    </div>
                </dl>
                <form method="POST" action="{{ route('logout') }}" class="mt-6">
                    @csrf
                    <button class="btn-secondary w-full"><x-icon name="logout" class="size-4"/>Вийти з системи</button>
                </form>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-500">Активні</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-600">{{ $summary['active'] }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-500">Завершені</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-700">{{ $summary['completed'] }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-500">Скасовані</p>
                    <p class="mt-1 text-2xl font-extrabold text-rose-600">{{ $summary['cancelled'] }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-500">Сума</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-900">@money($summary['spent'])</p>
                </div>
            </div>
        </aside>

        <section>
            <div class="flex items-center justify-between">
                <h2 class="text-2xl font-extrabold">Мої бронювання</h2>
                <span class="text-sm text-slate-500">Усього: {{ $bookings->count() }}</span>
            </div>

            @if ($bookings->isEmpty())
                <x-empty-state class="mt-6" icon="ticket" title="У вас ще немає бронювань"
                               text="Знайдіть готель у каталозі, оберіть дати та номер — бронювання з'явиться тут.">
                    <a href="{{ route('hotels.index') }}" class="btn-primary">Перейти до каталогу</a>
                </x-empty-state>
            @else
                <div class="mt-6 space-y-4">
                    @foreach ($bookings as $booking)
                        <article class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                            <img src="{{ $booking->hotel->imageUrl() }}" alt="" class="aspect-[4/3] w-full rounded-2xl object-cover sm:w-36">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-booking-status :booking="$booking"/>
                                    <span class="text-xs font-semibold text-slate-400">{{ $booking->code() }}</span>
                                </div>
                                <h3 class="mt-1.5 text-lg font-bold">
                                    <a href="{{ route('hotels.show', $booking->hotel) }}" class="hover:text-brand-700">{{ $booking->hotel->title }}</a>
                                </h3>
                                <p class="text-sm text-slate-500">{{ $booking->hotel->city }} · {{ $booking->room->name }} · {{ $booking->guests }} {{ plural_uk($booking->guests, 'гість|гості|гостей') }}</p>
                                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-600">
                                    <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-4 text-slate-400"/>{{ $booking->check_in->format('d.m.Y') }} — {{ $booking->check_out->format('d.m.Y') }} ({{ $booking->nights }} {{ plural_uk($booking->nights, 'ніч|ночі|ночей') }})</span>
                                    <span class="inline-flex items-center gap-1.5"><x-icon name="clock" class="size-4 text-slate-400"/>Подано {{ $booking->created_at->format('d.m.Y H:i') }}</span>
                                </div>
                            </div>
                            <div class="flex shrink-0 flex-row items-center justify-between gap-3 sm:flex-col sm:items-end">
                                <p class="font-display text-xl font-extrabold {{ $booking->isCancelled() ? 'text-slate-400 line-through' : 'text-slate-900' }}">@money($booking->total_price)</p>
                                <div class="flex gap-2">
                                    <a href="{{ route('bookings.show', $booking) }}" class="btn-secondary btn-sm">Деталі</a>
                                    @if ($booking->canBeCancelled())
                                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                                              data-confirm="Номер у готелі «{{ $booking->hotel->title }}» стане доступним для інших гостей."
                                              data-confirm-title="Скасувати бронювання {{ $booking->code() }}?" data-confirm-button="Так, скасувати">
                                            @csrf @method('PATCH')
                                            <button class="btn-sm btn border border-rose-200 bg-white text-rose-600 hover:bg-rose-50">Скасувати</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
