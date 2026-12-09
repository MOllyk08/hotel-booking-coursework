{{-- Пошукова форма бронювання (головна сторінка) --}}
<form method="GET" action="{{ route('hotels.index') }}" data-date-range
      class="grid gap-3 rounded-3xl bg-white p-3 shadow-2xl shadow-brand-950/20 ring-1 ring-black/5 md:grid-cols-[1.4fr_1fr_1fr_0.8fr_auto] md:items-end md:gap-2 md:p-2.5">
    <label class="block rounded-2xl px-3 py-2 transition hover:bg-slate-50">
        <span class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="map-pin" class="size-4 text-brand-600"/>Куди</span>
        <input type="text" name="q" placeholder="Місто або назва готелю" class="mt-1 w-full border-0 bg-transparent p-0 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:ring-0 focus:outline-none">
    </label>
    <label class="block rounded-2xl px-3 py-2 transition hover:bg-slate-50 md:border-l md:border-slate-100">
        <span class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="calendar" class="size-4 text-brand-600"/>Заїзд</span>
        <input type="date" name="check_in" data-check-in min="{{ today()->toDateString() }}" class="mt-1 w-full border-0 bg-transparent p-0 text-sm font-semibold text-slate-900 focus:ring-0 focus:outline-none">
    </label>
    <label class="block rounded-2xl px-3 py-2 transition hover:bg-slate-50 md:border-l md:border-slate-100">
        <span class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="calendar" class="size-4 text-brand-600"/>Виїзд</span>
        <input type="date" name="check_out" data-check-out min="{{ today()->addDay()->toDateString() }}" class="mt-1 w-full border-0 bg-transparent p-0 text-sm font-semibold text-slate-900 focus:ring-0 focus:outline-none">
    </label>
    <label class="block rounded-2xl px-3 py-2 transition hover:bg-slate-50 md:border-l md:border-slate-100">
        <span class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="users" class="size-4 text-brand-600"/>Гості</span>
        <select name="guests" class="mt-1 w-full border-0 bg-transparent p-0 text-sm font-semibold text-slate-900 focus:ring-0 focus:outline-none">
            @for ($g = 1; $g <= 6; $g++)
                <option value="{{ $g }}" @selected($g === 2)>{{ $g }} {{ $g === 1 ? 'гість' : ($g < 5 ? 'гості' : 'гостей') }}</option>
            @endfor
        </select>
    </label>
    <button type="submit" class="btn-primary btn-lg h-full min-h-14">
        <x-icon name="search"/>Знайти
    </button>
</form>
