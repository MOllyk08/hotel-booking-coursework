@extends('layouts.admin')

@section('title', 'Редагування — '.$hotel->title)
@section('heading', 'Редагування: '.$hotel->title)
@section('actions')
    <a href="{{ route('hotels.show', $hotel) }}" class="btn-secondary" target="_blank"><x-icon name="external" class="size-4"/><span class="hidden sm:inline">На сайті</span></a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.hotels.update', $hotel) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.hotels._form')
    </form>
@endsection
