{{-- Повідомлення про успішні та неуспішні дії (сесійні flash-дані) --}}
@php
    $messages = array_filter([
        'success' => session('success'),
        'error' => session('error'),
    ]);
@endphp
@if ($messages)
    <div {{ $attributes->merge(['class' => 'space-y-2']) }}>
        @foreach ($messages as $type => $message)
            <div data-flash="{{ $type }}" role="alert"
                 class="flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm shadow-sm transition duration-300
                        {{ $type === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
                <x-icon :name="$type === 'success' ? 'check-circle' : 'alert'"
                        class="mt-0.5 size-5 shrink-0 {{ $type === 'success' ? 'text-emerald-600' : 'text-rose-600' }}"/>
                <p class="flex-1 font-medium">{{ $message }}</p>
                <button type="button" data-flash-close class="rounded-md p-0.5 opacity-60 hover:opacity-100" aria-label="Закрити">
                    <x-icon name="x" class="size-4"/>
                </button>
            </div>
        @endforeach
    </div>
@endif
