{{-- Спільна форма створення та редагування готелю --}}
@php
    $rooms = old('rooms', $hotel->exists
        ? $hotel->rooms->map(fn ($r) => $r->only(['id', 'name', 'description', 'max_guests', 'price_per_night', 'quantity']))->values()->all()
        : [['id' => null, 'name' => 'Стандарт', 'description' => '', 'max_guests' => 2, 'price_per_night' => '', 'quantity' => 1]]);
    $selectedAmenities = collect(old('amenities', $hotel->exists ? $hotel->amenities->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $dt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '';
@endphp

@if ($errors->any())
    <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4" role="alert">
        <p class="flex items-center gap-2 font-bold text-rose-800"><x-icon name="alert" class="size-5"/>Форму не збережено — виправте помилки ({{ $errors->count() }})</p>
        <ul class="mt-2 list-disc space-y-0.5 pl-6 text-sm text-rose-700">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid gap-6 xl:grid-cols-[1fr_340px]">
    <div class="space-y-6">
        <section class="card p-6">
            <h2 class="text-base font-bold">Основна інформація</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="title" class="label">Назва готелю *</label>
                    <input id="title" name="title" value="{{ old('title', $hotel->title) }}" maxlength="150" class="input @error('title') input-error @enderror" placeholder="Напр., Дніпровська панорама">
                    <x-field-error name="title"/>
                </div>
                <div>
                    <label for="category_id" class="label">Категорія *</label>
                    <select id="category_id" name="category_id" class="input @error('category_id') input-error @enderror">
                        <option value="">— Оберіть категорію —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $hotel->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="category_id"/>
                </div>
                <div>
                    <label for="stars" class="label">Кількість зірок *</label>
                    <select id="stars" name="stars" class="input @error('stars') input-error @enderror">
                        @for ($s = 1; $s <= 5; $s++)
                            <option value="{{ $s }}" @selected((int) old('stars', $hotel->stars) === $s)>{{ str_repeat('★', $s) }} ({{ $s }})</option>
                        @endfor
                    </select>
                    <x-field-error name="stars"/>
                </div>
                <div class="sm:col-span-2">
                    <label for="short_description" class="label">Короткий опис для картки каталогу *</label>
                    <input id="short_description" name="short_description" value="{{ old('short_description', $hotel->short_description) }}" maxlength="255" class="input @error('short_description') input-error @enderror">
                    <x-field-error name="short_description"/>
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="label">Повний опис * <span class="font-normal text-slate-400">(20–5000 символів)</span></label>
                    <textarea id="description" name="description" rows="7" class="input @error('description') input-error @enderror">{{ old('description', $hotel->description) }}</textarea>
                    <x-field-error name="description"/>
                </div>
            </div>
        </section>

        <section class="card p-6">
            <h2 class="text-base font-bold">Розташування та сезон</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="city" class="label">Місто *</label>
                    <input id="city" name="city" value="{{ old('city', $hotel->city) }}" class="input @error('city') input-error @enderror">
                    <x-field-error name="city"/>
                </div>
                <div>
                    <label for="address" class="label">Адреса *</label>
                    <input id="address" name="address" value="{{ old('address', $hotel->address) }}" class="input @error('address') input-error @enderror">
                    <x-field-error name="address"/>
                </div>
                <div>
                    <label for="starts_at" class="label">Початок сезону (дата і час) *</label>
                    <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $dt($hotel->starts_at)) }}" class="input @error('starts_at') input-error @enderror">
                    <x-field-error name="starts_at"/>
                </div>
                <div>
                    <label for="ends_at" class="label">Завершення сезону (дата і час) *</label>
                    <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $dt($hotel->ends_at)) }}" class="input @error('ends_at') input-error @enderror">
                    <x-field-error name="ends_at"/>
                </div>
                <div>
                    <label for="check_in_time" class="label">Час заїзду *</label>
                    <input id="check_in_time" type="time" name="check_in_time" value="{{ old('check_in_time', substr((string) $hotel->check_in_time, 0, 5)) }}" class="input @error('check_in_time') input-error @enderror">
                    <x-field-error name="check_in_time"/>
                </div>
                <div>
                    <label for="check_out_time" class="label">Час виїзду *</label>
                    <input id="check_out_time" type="time" name="check_out_time" value="{{ old('check_out_time', substr((string) $hotel->check_out_time, 0, 5)) }}" class="input @error('check_out_time') input-error @enderror">
                    <x-field-error name="check_out_time"/>
                </div>
            </div>
        </section>

        <section class="card p-6" data-rooms>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold">Типи номерів *</h2>
                    <p class="text-sm text-slate-500">Місткість готелю обчислюється автоматично як сума кількості номерів.</p>
                </div>
                <div class="rounded-2xl bg-brand-50 px-4 py-2 text-right ring-1 ring-brand-200">
                    <p class="text-xs font-semibold text-brand-700">Максимальна кількість місць</p>
                    <p class="font-display text-2xl font-extrabold text-brand-800" data-capacity>{{ $hotel->capacity ?? 0 }}</p>
                </div>
            </div>
            <x-field-error name="capacity"/>
            <x-field-error name="rooms"/>
            <p data-rooms-alert hidden class="field-error"></p>

            <div class="mt-5 space-y-3" data-rooms-list>
                @foreach ($rooms as $i => $room)
                    @include('admin.hotels._room-row', ['i' => $i, 'room' => $room])
                @endforeach
            </div>
            <template id="room-template">
                @include('admin.hotels._room-row', ['i' => '__i__', 'room' => ['id' => null, 'name' => '', 'description' => '', 'max_guests' => 2, 'price_per_night' => '', 'quantity' => 1]])
            </template>
            <button type="button" data-room-add class="btn-secondary mt-4"><x-icon name="plus" class="size-4"/>Додати тип номера</button>
        </section>

        <section class="card p-6">
            <h2 class="text-base font-bold">Зручності</h2>
            <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($amenities as $amenity)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm transition hover:border-brand-300 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">
                        <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" class="size-4 accent-brand-600" @checked($selectedAmenities->contains($amenity->id))>
                        <x-icon :name="$amenity->icon" class="size-4 text-brand-600"/>{{ $amenity->name }}
                    </label>
                @endforeach
            </div>
        </section>
    </div>

    <div class="space-y-6">
        <section class="card p-6">
            <h2 class="text-base font-bold">Статус публікації</h2>
            <div class="mt-4 space-y-2">
                @foreach ($statuses as $value => $label)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 transition has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">
                        <input type="radio" name="status" value="{{ $value }}" class="mt-1 size-4 accent-brand-600" @checked(old('status', $hotel->status) === $value)>
                        <span>
                            <span class="block text-sm font-semibold">{{ $label }}</span>
                            <span class="text-xs text-slate-500">{{ ['draft' => 'Прихований від відвідувачів', 'published' => 'Доступний у каталозі для бронювання', 'archived' => 'Видимий за посиланням, без нових бронювань'][$value] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-field-error name="status"/>
        </section>

        <section class="card p-6">
            <h2 class="text-base font-bold">Головне зображення {{ $hotel->exists ? '' : '*' }}</h2>
            <p class="mt-1 text-xs text-slate-500">JPEG, PNG або WebP, не більше 2 МБ.</p>
            @if ($hotel->image_path)
                <img src="{{ $hotel->imageUrl() }}" alt="Поточне зображення" class="mt-4 aspect-[4/3] w-full rounded-xl object-cover">
                <p class="mt-2 text-xs text-slate-500">Поточне зображення. Завантажте нове, щоб замінити його.</p>
            @endif
            <label class="mt-4 flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 px-4 py-6 text-center transition hover:border-brand-400 hover:bg-brand-50/40">
                <x-icon name="upload" class="size-6 text-brand-600"/>
                <span class="text-sm font-semibold text-slate-700">Обрати файл</span>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input="image-preview" class="sr-only">
            </label>
            <div id="image-preview" class="mt-3 grid gap-2"></div>
            <x-field-error name="image"/>
        </section>

        <section class="card p-6">
            <h2 class="text-base font-bold">Галерея</h2>
            <p class="mt-1 text-xs text-slate-500">До 8 файлів за раз, кожен до 2 МБ.</p>
            @if ($hotel->exists && $hotel->images->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-2">
                    @foreach ($hotel->images as $image)
                        <label class="group relative cursor-pointer overflow-hidden rounded-xl">
                            <img src="{{ $image->url() }}" alt="" class="aspect-[4/3] w-full object-cover">
                            <span class="absolute inset-x-0 bottom-0 flex items-center gap-1.5 bg-slate-900/70 px-2 py-1 text-xs text-white">
                                <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" class="accent-rose-500"> Видалити
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
            <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" data-image-input="gallery-preview"
                   class="mt-4 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
            <div id="gallery-preview" class="mt-3 grid grid-cols-2 gap-2"></div>
            <x-field-error name="gallery"/>
            @foreach ($errors->get('gallery.*') as $messages)
                @foreach ($messages as $message)<p class="field-error">{{ $message }}</p>@endforeach
            @endforeach
        </section>

        <div class="card sticky top-24 flex flex-col gap-2 p-4">
            <button type="submit" class="btn-primary btn-lg w-full"><x-icon name="check" class="size-5"/>{{ $hotel->exists ? 'Зберегти зміни' : 'Створити готель' }}</button>
            <a href="{{ $hotel->exists ? route('admin.hotels.show', $hotel) : route('admin.hotels.index') }}" class="btn-ghost w-full">Скасувати</a>
        </div>
    </div>
</div>
