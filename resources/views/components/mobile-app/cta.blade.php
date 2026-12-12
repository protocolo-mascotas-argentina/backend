<div {{ $attributes->merge(['class' => 'flex']) }} data-mobile-app-cta>
    @if($variant === 'hero')
        <a href="{{ $url }}"
           class="group inline-flex items-center gap-2 rounded-full bg-primary px-6 py-3 text-base font-semibold text-primary-content shadow-sm shadow-primary/30 transition hover:bg-orange-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-base-100">
            Abrir la app
            <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
            </svg>
        </a>
    @else
        <a href="{{ $url }}"
           class="dui-btn dui-btn-primary dui-btn-lg dui-btn-block h-auto gap-3 py-4 text-base shadow-lg sm:w-auto sm:px-10">
            <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>
            </svg>
            Usá la app para llevar los casos en tu bolsillo
        </a>
    @endif
</div>
