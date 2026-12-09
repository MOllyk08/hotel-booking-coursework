@php $err = fn ($field) => $errors->has("rooms.$i.$field") ? 'input-error' : ''; @endphp
<div data-room-row class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
    <input type="hidden" data-name="id" name="rooms[{{ $i }}][id]" value="{{ $room['id'] ?? '' }}">
    <div class="mb-3 flex items-center justify-between">
        <span class="text-xs font-bold tracking-wide text-slate-500 uppercase">Тип номера № <span data-room-number>{{ is_int($i) ? $i + 1 : '' }}</span></span>
        <button type="button" data-room-remove class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">
            <x-icon name="trash" class="size-3.5"/>Видалити
        </button>
    </div>
    <div class="grid gap-3 sm:grid-cols-12">
        <div class="sm:col-span-5">
            <label class="label text-xs">Назва</label>
            <input data-name="name" name="rooms[{{ $i }}][name]" value="{{ $room['name'] ?? '' }}" class="input {{ $err('name') }}" placeholder="Standard">
        </div>
        <div class="sm:col-span-2">
            <label class="label text-xs">Гостей</label>
            <input data-name="max_guests" type="number" min="1" max="10" name="rooms[{{ $i }}][max_guests]" value="{{ $room['max_guests'] ?? 2 }}" class="input {{ $err('max_guests') }}">
        </div>
        <div class="sm:col-span-3">
            <label class="label text-xs">Ціна за ніч, ₴</label>
            <input data-name="price_per_night" type="number" min="100" step="50" name="rooms[{{ $i }}][price_per_night]" value="{{ $room['price_per_night'] ?? '' }}" class="input {{ $err('price_per_night') }}">
        </div>
        <div class="sm:col-span-2">
            <label class="label text-xs">Кількість</label>
            <input data-name="quantity" type="number" min="1" max="1000" name="rooms[{{ $i }}][quantity]" value="{{ $room['quantity'] ?? 1 }}" class="input {{ $err('quantity') }}">
        </div>
        <div class="sm:col-span-12">
            <input data-name="description" name="rooms[{{ $i }}][description]" value="{{ $room['description'] ?? '' }}" class="input" placeholder="Короткий опис (необов'язково)">
        </div>
    </div>
    @foreach (['name', 'max_guests', 'price_per_night', 'quantity', 'description'] as $field)
        <x-field-error :name="'rooms.'.$i.'.'.$field"/>
    @endforeach
</div>
