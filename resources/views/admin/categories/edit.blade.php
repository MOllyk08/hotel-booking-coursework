@extends('layouts.admin')

@section('title', 'Редагування категорії')
@section('heading', 'Редагування категорії')

@section('content')
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="card max-w-xl space-y-4 p-6" novalidate>
        @csrf @method('PUT')
        <div>
            <label for="name" class="label">Назва *</label>
            <input id="name" name="name" value="{{ old('name', $category->name) }}" class="input @error('name') input-error @enderror">
            <x-field-error name="name"/>
        </div>
        <div>
            <label for="slug" class="label">Slug</label>
            <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" class="input @error('slug') input-error @enderror">
            <x-field-error name="slug"/>
        </div>
        <div>
            <label for="description" class="label">Опис</label>
            <textarea id="description" name="description" rows="3" class="input">{{ old('description', $category->description) }}</textarea>
        </div>
        <div class="flex gap-2">
            <button class="btn-primary"><x-icon name="check" class="size-4"/>Зберегти</button>
            <a href="{{ route('admin.categories.index') }}" class="btn-ghost">Скасувати</a>
        </div>
    </form>
@endsection
