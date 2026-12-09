{{-- Пагінація у стилі застосунку (Paginator::defaultView) --}}
@if ($paginator->hasPages())
    <nav class="flex flex-col items-center justify-between gap-4 sm:flex-row" aria-label="Посторінкова навігація">
        <p class="text-sm text-slate-500">
            Показано <span class="font-semibold text-slate-800">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            з <span class="font-semibold text-slate-800">{{ $paginator->total() }}</span>
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="icon-btn cursor-not-allowed opacity-40"><x-icon name="chevron-left" class="size-4"/></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="icon-btn" aria-label="Попередня сторінка"><x-icon name="chevron-left" class="size-4"/></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-slate-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex size-9 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white shadow-sm">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="icon-btn" aria-label="Наступна сторінка"><x-icon name="chevron-right" class="size-4"/></a>
            @else
                <span class="icon-btn cursor-not-allowed opacity-40"><x-icon name="chevron-right" class="size-4"/></span>
            @endif
        </div>
    </nav>
@endif
