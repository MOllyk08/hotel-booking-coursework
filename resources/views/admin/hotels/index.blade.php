@extends('layouts.admin')

@section('title', 'Готелі')
@section('heading', 'Готелі')
@section('actions')
    <a href="{{ route('admin.hotels.create') }}" class="btn-primary"><x-icon name="plus" class="size-4"/>Додати готель</a>
@endsection

@section('content')
    @php
        $tabs = ['' => 'Усі', 'published' => 'Опубліковані', 'draft' => 'Чернетки', 'archived' => 'Архів'];
        $current = request('status', '');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-1 rounded-2xl bg-white p-1 ring-1 ring-slate-200">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.hotels.index', array_filter(['status' => $key, 'q' => request('q'), 'category' => request('category')])) }}"
                   class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ $current === $key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $label }}
                    <span class="ml-1 text-xs opacity-70">{{ $key === '' ? $statusCounts->sum() : ($statusCounts[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="hidden" name="status" value="{{ $current }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Назва або місто" class="input w-56">
            <select name="category" class="input w-48">
                <option value="">Усі категорії</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="btn-secondary"><x-icon name="search" class="size-4"/>Знайти</button>
        </form>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-clean">
                <thead>
                <tr>
                    <th>Готель</th>
                    <th>Категорія</th>
                    <th>Сезон</th>
                    <th class="text-center">Номерів</th>
                    <th class="text-center">Активних бронювань</th>
                    <th>Статус</th>
                    <th class="text-right">Дії</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($hotels as $hotel)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="{{ $hotel->imageUrl() }}" alt="" class="size-12 shrink-0 rounded-xl object-cover">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.hotels.show', $hotel) }}" class="block max-w-64 truncate font-semibold text-slate-900 hover:text-brand-700">{{ $hotel->title }}</a>
                                    <p class="text-xs text-slate-500">{{ $hotel->city }} · <x-stars :count="$hotel->stars" size="size-3" class="align-middle"/></p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">{{ $hotel->category->name }}</td>
                        <td class="whitespace-nowrap text-xs">{{ $hotel->starts_at->format('d.m.Y') }}<br><span class="text-slate-400">до {{ $hotel->ends_at->format('d.m.Y') }}</span></td>
                        <td class="text-center font-semibold">{{ $hotel->capacity }}</td>
                        <td class="text-center">
                            <a href="{{ route('admin.hotels.bookings', $hotel) }}" class="font-semibold text-brand-700 hover:underline">{{ $hotel->active_bookings_count }}</a>
                        </td>
                        <td><x-hotel-status :status="$hotel->status"/></td>
                        <td>
                            <div class="flex justify-end gap-1.5">
                                <a href="{{ route('admin.hotels.show', $hotel) }}" class="icon-btn" title="Переглянути"><x-icon name="eye" class="size-4"/></a>
                                <a href="{{ route('admin.hotels.edit', $hotel) }}" class="icon-btn" title="Редагувати"><x-icon name="pencil" class="size-4"/></a>
                                <a href="{{ route('admin.hotels.bookings', $hotel) }}" class="icon-btn" title="Бронювання"><x-icon name="list" class="size-4"/></a>
                                @if (! $hotel->isPublished())
                                    <form method="POST" action="{{ route('admin.hotels.status', $hotel) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="published">
                                        <button class="icon-btn hover:text-emerald-600" title="Опублікувати"><x-icon name="upload" class="size-4"/></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.hotels.status', $hotel) }}"
                                          data-confirm="Готель зникне з каталогу, нові бронювання стануть неможливими. Наявні бронювання збережуться." data-confirm-title="Перенести «{{ $hotel->title }}» до архіву?" data-confirm-button="До архіву">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="archived">
                                        <button class="icon-btn hover:text-amber-600" title="Архівувати"><x-icon name="archive" class="size-4"/></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.hotels.destroy', $hotel) }}"
                                      data-confirm="{{ $hotel->active_bookings_count || $hotel->bookings()->exists() ? 'Готель має бронювання — система не дозволить його видалити. Скористайтеся архівуванням.' : 'Запис, типи номерів і фотографії буде видалено без можливості відновлення.' }}"
                                      data-confirm-title="Видалити «{{ $hotel->title }}»?" data-confirm-button="Видалити">
                                    @csrf @method('DELETE')
                                    <button class="icon-btn hover:border-rose-200 hover:text-rose-600" title="Видалити"><x-icon name="trash" class="size-4"/></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-500">Готелів не знайдено.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($hotels->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $hotels->links() }}</div>
        @endif
    </div>
@endsection
