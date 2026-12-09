@extends('layouts.admin')

@section('title', 'Категорії')
@section('heading', 'Категорії готелів')

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <section class="card overflow-hidden">
            <table class="table-clean">
                <thead><tr><th>Назва</th><th>Slug</th><th class="text-center">Готелів</th><th class="text-right">Дії</th></tr></thead>
                <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td><p class="font-semibold text-slate-900">{{ $category->name }}</p><p class="text-xs text-slate-500">{{ $category->description }}</p></td>
                        <td class="font-mono text-xs">{{ $category->slug }}</td>
                        <td class="text-center font-semibold">{{ $category->hotels_count }}</td>
                        <td>
                            <div class="flex justify-end gap-1.5">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="icon-btn" title="Редагувати"><x-icon name="pencil" class="size-4"/></a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                      data-confirm="{{ $category->hotels_count ? 'Категорія містить готелі — видалення буде заблоковано.' : 'Категорію буде видалено.' }}" data-confirm-title="Видалити «{{ $category->name }}»?" data-confirm-button="Видалити">
                                    @csrf @method('DELETE')
                                    <button class="icon-btn hover:text-rose-600" title="Видалити"><x-icon name="trash" class="size-4"/></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section class="card p-6">
            <h2 class="font-bold">Нова категорія</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-4 space-y-4" novalidate>
                @csrf
                <div>
                    <label for="name" class="label">Назва *</label>
                    <input id="name" name="name" value="{{ old('name') }}" class="input @error('name') input-error @enderror">
                    <x-field-error name="name"/>
                </div>
                <div>
                    <label for="slug" class="label">Slug <span class="font-normal text-slate-400">(латиницею, необов'язково)</span></label>
                    <input id="slug" name="slug" value="{{ old('slug') }}" class="input @error('slug') input-error @enderror" placeholder="spa-hotels">
                    <x-field-error name="slug"/>
                </div>
                <div>
                    <label for="description" class="label">Опис</label>
                    <textarea id="description" name="description" rows="3" class="input">{{ old('description') }}</textarea>
                </div>
                <button class="btn-primary w-full"><x-icon name="plus" class="size-4"/>Додати категорію</button>
            </form>
        </section>
    </div>
@endsection
