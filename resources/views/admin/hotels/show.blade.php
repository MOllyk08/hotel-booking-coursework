@extends('layouts.admin')

@section('title', $hotel->title)
@section('heading', $hotel->title)
@section('actions')
    <div class="flex gap-2">
        <a href="{{ route('hotels.show', $hotel) }}" target="_blank" class="btn-secondary hidden sm:inline-flex"><x-icon name="external" class="size-4"/>На сайті</a>
        <a href="{{ route('admin.hotels.edit', $hotel) }}" class="btn-primary"><x-icon name="pencil" class="size-4"/>Редагувати</a>
    </div>
@endsection

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            <section class="card overflow-hidden">
                <div class="grid md:grid-cols-[320px_1fr]">
                    <img src="{{ $hotel->imageUrl() }}" alt="" class="h-full max-h-72 w-full object-cover">
                    <div class="p-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-hotel-status :status="$hotel->status"/>
                            <span class="badge bg-slate-100 text-slate-600">{{ $hotel->category->name }}</span>
                            <x-stars :count="$hotel->stars"/>
                        </div>
                        <h2 class="mt-3 text-2xl font-extrabold">{{ $hotel->title }}</h2>
                        <p class="mt-1 flex items-center gap-1 text-sm text-slate-500"><x-icon name="map-pin" class="size-4"/>{{ $hotel->city }}, {{ $hotel->address }}</p>
                        <p class="mt-3 text-sm text-slate-600">{{ $hotel->short_description }}</p>
                        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div><dt class="text-xs text-slate-500">Початок сезону</dt><dd class="font-semibold">{{ $hotel->starts_at->format('d.m.Y H:i') }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Завершення сезону</dt><dd class="font-semibold">{{ $hotel->ends_at->format('d.m.Y H:i') }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Автор</dt><dd class="font-semibold">{{ $hotel->author->name }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Створено / оновлено</dt><dd class="font-semibold">{{ $hotel->created_at->format('d.m.Y') }} / {{ $hotel->updated_at->format('d.m.Y') }}</dd></div>
                        </dl>
                    </div>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-bold">Типи номерів</h2>
                    <p class="text-xs text-slate-500">Вільні номери — на ніч {{ $firstNight->format('d.m.Y') }}; пікова зайнятість — максимум одночасних активних бронювань у майбутньому.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-clean">
                        <thead><tr><th>Тип</th><th class="text-center">Гостей</th><th class="text-right">Ціна/ніч</th><th class="text-center">Кількість</th><th class="text-center">Активних</th><th class="text-center">Пік</th><th class="text-center">Вільно</th></tr></thead>
                        <tbody>
                        @foreach ($hotel->rooms as $room)
                            <tr>
                                <td><p class="font-semibold text-slate-900">{{ $room->name }}</p><p class="text-xs text-slate-500">{{ $room->description }}</p></td>
                                <td class="text-center">{{ $room->max_guests }}</td>
                                <td class="text-right whitespace-nowrap">@money($room->price_per_night)</td>
                                <td class="text-center font-semibold">{{ $room->quantity }}</td>
                                <td class="text-center">{{ $roomStats[$room->id]['active'] }}</td>
                                <td class="text-center">{{ $roomStats[$room->id]['peak'] }}</td>
                                <td class="text-center"><span class="badge {{ $roomStats[$room->id]['free'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $roomStats[$room->id]['free'] }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="font-bold">Опис</h2>
                <div class="prose-hotel mt-3 text-sm">
                    @foreach (preg_split("/\n\s*\n/", $hotel->description) as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                </div>
                @if ($hotel->amenities->isNotEmpty())
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($hotel->amenities as $amenity)
                            <span class="badge bg-slate-100 text-slate-700"><x-icon :name="$amenity->icon" class="size-3.5"/>{{ $amenity->name }}</span>
                        @endforeach
                    </div>
                @endif
                @if ($hotel->images->isNotEmpty())
                    <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-4">
                        @foreach ($hotel->images as $image)
                            <img src="{{ $image->url() }}" alt="" class="aspect-[4/3] w-full rounded-xl object-cover">
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            <div class="grid grid-cols-2 gap-4">
                <x-stat-card label="Місць" :value="$hotel->capacity" icon="door"/>
                <x-stat-card label="Активних" :value="$bookingsActive" icon="ticket" tone="emerald"/>
                <x-stat-card label="Скасованих" :value="$bookingsCancelled" icon="x" tone="rose"/>
                <x-stat-card label="Дохід" :value="number_format($revenue, 0, ',', ' ')" icon="wallet" tone="amber" hint="грн, активні"/>
            </div>

            <section class="card p-5">
                <h2 class="font-bold">Керування</h2>
                <div class="mt-4 grid gap-2">
                    <a href="{{ route('admin.hotels.bookings', $hotel) }}" class="btn-secondary justify-start"><x-icon name="list" class="size-4"/>Бронювання готелю</a>
                    @foreach (['published' => ['Опублікувати', 'upload'], 'archived' => ['Перенести до архіву', 'archive'], 'draft' => ['Зробити чернеткою', 'eye-off']] as $status => [$label, $icon])
                        @if ($hotel->status !== $status)
                            <form method="POST" action="{{ route('admin.hotels.status', $hotel) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <button class="btn-secondary w-full justify-start"><x-icon :name="$icon" class="size-4"/>{{ $label }}</button>
                            </form>
                        @endif
                    @endforeach
                    <form method="POST" action="{{ route('admin.hotels.destroy', $hotel) }}"
                          data-confirm="{{ $bookingsActive + $bookingsCancelled > 0 ? 'Готель має бронювання — видалення буде заблоковано. Скористайтеся архівуванням.' : 'Готель, типи номерів і фото буде видалено назавжди.' }}"
                          data-confirm-title="Видалити «{{ $hotel->title }}»?" data-confirm-button="Видалити">
                        @csrf @method('DELETE')
                        <button class="btn w-full justify-start border border-rose-200 bg-white text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="size-4"/>Видалити готель</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
