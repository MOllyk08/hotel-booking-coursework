@extends('layouts.app')

@section('title', $hotel->title)

@php
    $photos = collect([['url' => $hotel->imageUrl(), 'alt' => $hotel->title]])
        ->merge($hotel->images->map(fn ($image) => ['url' => $image->url(), 'alt' => $hotel->title]));
    $minDate = $hotel->firstBookableDate()->toDateString();
    $maxDate = $hotel->ends_at->toDateString();
    $maxGuests = max(1, (int) $hotel->rooms->max('max_guests'));
    $selectedRoom = (int) old('room_id', $hotel->rooms->first(fn ($r) => ($freeByType[$r->id] ?? 0) > 0 && $r->max_guests >= $guests)?->id);
    $amenityIcons = $hotel->amenities;
@endphp

@section('content')
    <div class="container-page py-8">
        <nav class="text-sm text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-brand-700">Головна</a> <span class="mx-1">/</span>
            <a href="{{ route('hotels.index') }}" class="hover:text-brand-700">Каталог</a> <span class="mx-1">/</span>
            <span class="text-slate-700">{{ $hotel->title }}</span>
        </nav>

        {{-- Заголовок --}}
        <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('hotels.index', ['category' => $hotel->category->slug]) }}" class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-600/20">
                        <x-icon name="tag" class="size-3.5"/>{{ $hotel->category->name }}
                    </a>
                    <x-stars :count="$hotel->stars"/>
                    <span class="text-xs font-semibold text-slate-500">{{ $hotel->stars }}-зірковий готель</span>
                    @unless ($hotel->isPublished())
                        <x-hotel-status :status="$hotel->status"/>
                    @endunless
                </div>
                <h1 class="mt-3 text-3xl font-extrabold sm:text-4xl">{{ $hotel->title }}</h1>
                <p class="mt-2 flex items-center gap-1.5 text-slate-600">
                    <x-icon name="map-pin" class="size-5 text-brand-600"/>{{ $hotel->city }}, {{ $hotel->address }}
                </p>
            </div>
            @if ($hotel->priceFrom())
                <div class="text-right">
                    <p class="text-sm text-slate-500">Ціна за ніч від</p>
                    <p class="font-display text-3xl font-extrabold text-slate-900">@money($hotel->priceFrom())</p>
                </div>
            @endif
        </div>

        @if ($hotel->isArchived())
            <div class="mt-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <x-icon name="archive" class="mt-0.5 size-5 shrink-0"/>
                <p><strong>Готель в архіві.</strong> Сторінка доступна для перегляду, але нові бронювання заборонені.</p>
            </div>
        @elseif ($hotel->isDraft())
            <div class="mt-6 flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-100 p-4 text-sm text-slate-700">
                <x-icon name="eye-off" class="mt-0.5 size-5 shrink-0"/>
                <p><strong>Чернетка.</strong> Сторінку бачить лише адміністратор — у публічному каталозі готель не відображається.</p>
            </div>
        @endif

        {{-- Галерея фотографій --}}
        <div class="mt-6 grid gap-3 lg:grid-cols-[1fr_220px]" data-gallery>
            <div class="relative overflow-hidden rounded-3xl bg-slate-100">
                <img data-gallery-main src="{{ $photos[0]['url'] }}" alt="{{ $hotel->title }}" class="aspect-[16/9] w-full object-cover">
                @if ($photos->count() > 1)
                    <button type="button" data-gallery-prev class="absolute top-1/2 left-4 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-slate-800 shadow-lg hover:bg-white" aria-label="Попереднє фото"><x-icon name="chevron-left"/></button>
                    <button type="button" data-gallery-next class="absolute top-1/2 right-4 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-slate-800 shadow-lg hover:bg-white" aria-label="Наступне фото"><x-icon name="chevron-right"/></button>
                    <span data-gallery-counter class="absolute right-4 bottom-4 rounded-full bg-slate-900/70 px-3 py-1 text-xs font-semibold text-white">1 / {{ $photos->count() }}</span>
                @endif
            </div>
            <div class="grid grid-cols-3 gap-3 lg:grid-cols-1 lg:content-start">
                @foreach ($photos as $photo)
                    <button type="button" data-gallery-thumb data-full="{{ $photo['url'] }}" data-alt="{{ $photo['alt'] }}"
                            class="overflow-hidden rounded-2xl bg-slate-100 transition hover:opacity-100">
                        <img src="{{ $photo['url'] }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-10 grid gap-10 lg:grid-cols-[1fr_400px]">
            <div class="space-y-10">
                {{-- Ключова інформація про доступність --}}
                <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="card p-4">
                        <p class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="calendar" class="size-4"/>Сезон</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $hotel->starts_at->format('d.m.Y') }} — {{ $hotel->ends_at->format('d.m.Y') }}</p>
                    </div>
                    <div class="card p-4">
                        <p class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="door" class="size-4"/>Номерів усього</p>
                        <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $hotel->capacity }}</p>
                    </div>
                    <div class="card p-4">
                        <p class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="ticket" class="size-4"/>Активних бронювань</p>
                        <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $activeBookings }}</p>
                    </div>
                    <div class="card p-4 {{ $freeTotal === 0 ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50' }}">
                        <p class="flex items-center gap-1.5 text-xs font-semibold {{ $freeTotal === 0 ? 'text-rose-700' : 'text-emerald-700' }}"><x-icon name="bed" class="size-4"/>Вільно {{ $checkIn->format('d.m') }}–{{ $checkOut->format('d.m') }}</p>
                        <p class="mt-1 text-2xl font-extrabold {{ $freeTotal === 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $freeTotal }} <span class="text-sm font-semibold">з {{ $hotel->capacity }}</span></p>
                    </div>
                </section>

                <section>
                    <h2 class="text-2xl font-extrabold">Про готель</h2>
                    <div class="prose-hotel mt-4">
                        @foreach (preg_split("/\n\s*\n/", $hotel->description) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                    <div class="mt-6 flex flex-wrap gap-4 text-sm text-slate-600">
                        <span class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200"><x-icon name="login" class="size-4 text-brand-600"/>Заїзд з {{ substr($hotel->check_in_time, 0, 5) }}</span>
                        <span class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200"><x-icon name="logout" class="size-4 text-brand-600"/>Виїзд до {{ substr($hotel->check_out_time, 0, 5) }}</span>
                    </div>
                </section>

                @if ($hotel->amenities->isNotEmpty())
                    <section>
                        <h2 class="text-2xl font-extrabold">Зручності</h2>
                        <ul class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($hotel->amenities as $amenity)
                                <li class="flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-sm font-medium text-slate-700 ring-1 ring-slate-200">
                                    <span class="grid size-9 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$amenity->icon" class="size-5"/></span>
                                    {{ $amenity->name }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section>
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <h2 class="text-2xl font-extrabold">Типи номерів і ціни</h2>
                        <p class="text-sm text-slate-500">Доступність на {{ $checkIn->format('d.m.Y') }} — {{ $checkOut->format('d.m.Y') }}{{ $datesSelected ? '' : ' (найближча ніч)' }}</p>
                    </div>
                    <div class="mt-4 space-y-3">
                        @foreach ($hotel->rooms as $room)
                            @php $free = $freeByType[$room->id] ?? 0; @endphp
                            <div class="card flex flex-wrap items-center gap-4 p-4 sm:flex-nowrap">
                                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-slate-100 text-slate-600"><x-icon name="bed" class="size-6"/></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-bold">{{ $room->name }}</h3>
                                    <p class="text-sm text-slate-500">{{ $room->description }}</p>
                                    <p class="mt-1 flex items-center gap-3 text-xs text-slate-500">
                                        <span class="inline-flex items-center gap-1"><x-icon name="users" class="size-4"/>до {{ $room->max_guests }} гостей</span>
                                        <span class="inline-flex items-center gap-1"><x-icon name="door" class="size-4"/>{{ $room->quantity }} {{ plural_uk($room->quantity, 'номер|номери|номерів') }}</span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="font-display text-lg font-extrabold">@money($room->price_per_night)</p>
                                    <p class="text-xs text-slate-500">за ніч</p>
                                </div>
                                <div class="w-28 text-right">
                                    @if ($free > 0)
                                        <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">Вільно: {{ $free }}</span>
                                    @else
                                        <span class="badge bg-rose-50 text-rose-700 ring-1 ring-rose-600/20">Зайнято</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Форма бронювання --}}
            <aside id="booking" class="lg:sticky lg:top-24 lg:self-start">
                <div class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-gradient-to-br from-brand-50 to-white px-6 py-5">
                        <h2 class="text-xl font-extrabold">Бронювання</h2>
                        <p class="mt-1 text-sm text-slate-600">Готель приймає гостей з {{ $hotel->starts_at->format('d.m.Y') }} до {{ $hotel->ends_at->format('d.m.Y') }}</p>
                    </div>

                    <div class="p-6">
                        @if ($userBooking)
                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                                <p class="flex items-center gap-2 font-bold text-emerald-900"><x-icon name="check-circle" class="size-5"/>У вас уже є бронювання</p>
                                <dl class="mt-3 space-y-1.5 text-sm text-emerald-900">
                                    <div class="flex justify-between"><dt>Номер</dt><dd class="font-semibold">{{ $userBooking->room->name }}</dd></div>
                                    <div class="flex justify-between"><dt>Дати</dt><dd class="font-semibold">{{ $userBooking->check_in->format('d.m') }} — {{ $userBooking->check_out->format('d.m.Y') }}</dd></div>
                                    <div class="flex justify-between"><dt>Вартість</dt><dd class="font-semibold">@money($userBooking->total_price)</dd></div>
                                    <div class="flex justify-between"><dt>Статус</dt><dd><x-booking-status :booking="$userBooking"/></dd></div>
                                </dl>
                            </div>
                            <div class="mt-4 grid gap-2">
                                <a href="{{ route('bookings.show', $userBooking) }}" class="btn-secondary">Деталі бронювання</a>
                                @if ($userBooking->canBeCancelled())
                                    <form method="POST" action="{{ route('bookings.cancel', $userBooking) }}"
                                          data-confirm="Номер стане доступним для інших гостей. Скасувати бронювання {{ $userBooking->code() }}?"
                                          data-confirm-title="Скасувати бронювання?" data-confirm-button="Так, скасувати">
                                        @csrf @method('PATCH')
                                        <button class="btn-danger w-full"><x-icon name="x" class="size-4"/>Скасувати бронювання</button>
                                    </form>
                                @endif
                            </div>
                            <p class="mt-3 text-xs text-slate-500">Один користувач може мати лише одне активне бронювання в готелі.</p>
                        @elseif (! $hotel->acceptsBookings())
                            <x-empty-state icon="archive" class="py-8" title="Бронювання недоступне"
                                           :text="$hotel->isArchived() ? 'Готель перенесено до архіву.' : ($hotel->seasonEnded() ? 'Сезон роботи готелю завершено.' : 'Готель ще не опубліковано.')"/>
                        @else
                            @error('booking')
                                <div class="mb-4 flex items-start gap-2 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-sm font-medium text-rose-800" role="alert">
                                    <x-icon name="alert" class="mt-0.5 size-4 shrink-0"/>{{ $message }}
                                </div>
                            @enderror

                            <form method="POST" action="{{ route('bookings.store', $hotel) }}" data-booking-form data-date-range class="space-y-4">
                                @csrf
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="check_in" class="label">Заїзд</label>
                                        <input id="check_in" type="date" name="check_in" data-check-in required
                                               min="{{ $minDate }}" max="{{ $maxDate }}" value="{{ old('check_in', $checkIn->toDateString()) }}"
                                               class="input px-2.5 @error('check_in') input-error @enderror">
                                    </div>
                                    <div>
                                        <label for="check_out" class="label">Виїзд</label>
                                        <input id="check_out" type="date" name="check_out" data-check-out required
                                               min="{{ $checkIn->copy()->addDay()->toDateString() }}" max="{{ $maxDate }}" value="{{ old('check_out', $checkOut->toDateString()) }}"
                                               class="input px-2.5 @error('check_out') input-error @enderror">
                                    </div>
                                </div>
                                <x-field-error name="check_in"/>
                                <x-field-error name="check_out"/>

                                <div class="flex items-end gap-3">
                                    <div class="flex-1">
                                        <label for="guests" class="label">Гостей</label>
                                        <select id="guests" name="guests" class="input">
                                            @for ($g = 1; $g <= $maxGuests; $g++)
                                                <option value="{{ $g }}" @selected((int) old('guests', $guests) === $g)>{{ $g }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                    <button type="button" data-check-availability class="btn-secondary"><x-icon name="refresh" class="size-4"/>Перевірити</button>
                                </div>
                                <x-field-error name="guests"/>

                                <fieldset>
                                    <legend class="label">Тип номера</legend>
                                    <div class="space-y-2">
                                        @foreach ($hotel->rooms as $room)
                                            @php $free = $freeByType[$room->id] ?? 0; @endphp
                                            <label data-room-option data-max-guests="{{ $room->max_guests }}" data-free="{{ $free }}"
                                                   class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 p-3 transition hover:border-brand-300">
                                                <input type="radio" name="room_id" value="{{ $room->id }}" data-price="{{ $room->price_per_night }}"
                                                       class="size-4 accent-brand-600" @checked($selectedRoom === $room->id)>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-sm font-semibold">{{ $room->name }}</span>
                                                    <span class="text-xs text-slate-500">до {{ $room->max_guests }} гостей · {{ $free > 0 ? "вільно $free" : 'немає вільних' }}</span>
                                                </span>
                                                <span class="text-sm font-bold">@money($room->price_per_night)</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <x-field-error name="room_id"/>

                                <div>
                                    <label for="comment" class="label">Побажання <span class="font-normal text-slate-400">(необов'язково)</span></label>
                                    <textarea id="comment" name="comment" rows="2" maxlength="500" class="input" placeholder="Напр., пізній заїзд">{{ old('comment') }}</textarea>
                                </div>

                                <div data-booking-summary class="rounded-2xl bg-slate-50 p-4"></div>

                                @if ($freeTotal === 0)
                                    <p class="flex items-start gap-2 text-sm font-medium text-rose-700"><x-icon name="alert" class="mt-0.5 size-4 shrink-0"/>На ці дати всі номери зайняті. Оберіть інші дати.</p>
                                @endif

                                @auth
                                    <button type="submit" class="btn-primary btn-lg w-full"><x-icon name="check" class="size-5"/>Забронювати</button>
                                @else
                                    <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="btn-primary btn-lg w-full"><x-icon name="login" class="size-5"/>Увійдіть, щоб забронювати</a>
                                    <p class="text-center text-xs text-slate-500">Немає облікового запису? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Зареєструйтеся</a></p>
                                @endauth
                            </form>
                        @endif
                    </div>
                </div>
            </aside>
        </div>

        @if ($similar->isNotEmpty())
            <section class="mt-16">
                <h2 class="text-2xl font-extrabold">Схожі готелі</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($similar as $item)
                        <x-hotel-card :hotel="$item"/>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
