@props(['count' => 0, 'size' => 'size-4'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }} title="{{ $count }} зірки" aria-label="{{ $count }} зірок">
    @for ($i = 1; $i <= 5; $i++)
        <svg class="{{ $size }} {{ $i <= $count ? 'text-sun-500' : 'text-slate-300' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2.8l2.8 5.8 6.4.8-4.7 4.4 1.2 6.4L12 17.1l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z"/>
        </svg>
    @endfor
</span>
