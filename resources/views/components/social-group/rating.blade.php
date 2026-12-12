@props(['rating' => null])

@if ($rating)
    <span class="inline-flex items-center gap-0.5 align-middle" title="{{ $rating }} de 5" aria-label="{{ $rating }} de 5">
        @for ($star = 1; $star <= 5; $star++)
            <svg class="h-4 w-4 {{ $star <= $rating ? 'text-warning' : 'text-base-content/20' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10 1.5l2.6 5.27 5.82.85-4.21 4.1.99 5.78L10 14.77l-5.2 2.73.99-5.78-4.21-4.1 5.82-.85L10 1.5z" />
            </svg>
        @endfor
    </span>
@else
    <span class="dui-badge dui-badge-ghost dui-badge-sm">Sin calificar</span>
@endif
