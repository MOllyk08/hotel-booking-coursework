@extends('layouts.admin')

@section('title', 'Новий готель')
@section('heading', 'Створення готелю')

@section('content')
    <form method="POST" action="{{ route('admin.hotels.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.hotels._form')
    </form>
@endsection
