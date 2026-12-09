@extends('layouts.admin')

@section('title', 'Користувачі')
@section('heading', 'Користувачі')

@section('content')
    <form method="GET" class="flex max-w-md gap-2">
        <input type="search" name="q" value="{{ $term }}" placeholder="Ім'я або email" class="input">
        <button class="btn-secondary"><x-icon name="search" class="size-4"/>Знайти</button>
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-clean">
                <thead><tr><th>Користувач</th><th>Роль</th><th class="text-center">Активних бронювань</th><th class="text-center">Скасованих</th><th class="text-right">Сума активних</th><th>Зареєстровано</th></tr></thead>
                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid size-9 place-items-center rounded-lg {{ $user->isAdmin() ? 'bg-slate-900 text-white' : 'bg-brand-100 text-brand-800' }} text-sm font-bold">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <div><p class="font-semibold text-slate-900">{{ $user->name }}</p><p class="text-xs text-slate-500">{{ $user->email }}</p></div>
                            </div>
                        </td>
                        <td><span class="badge {{ $user->isAdmin() ? 'bg-slate-900 text-white' : 'bg-brand-50 text-brand-700' }}">{{ $user->roleLabel() }}</span></td>
                        <td class="text-center font-semibold">{{ $user->active_bookings_count }}</td>
                        <td class="text-center">{{ $user->cancelled_bookings_count }}</td>
                        <td class="text-right whitespace-nowrap">@money($user->active_total ?? 0)</td>
                        <td class="text-xs">{{ $user->created_at->format('d.m.Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-slate-500">Користувачів не знайдено.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
