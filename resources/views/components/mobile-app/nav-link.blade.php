{{-- Opens the phone app; for visitors who came from it, goes back to the screen they left. --}}
<a href="{{ $url }}"
   x-data="{ returnUrl: sessionStorage.getItem('mm_app_return') }"
   :href="returnUrl || @js($url)"
   :aria-label="returnUrl ? 'Volver a la app' : 'Abrir la app'"
   :title="returnUrl ? 'Volver a la app' : 'Abrir la app'"
   :class="returnUrl && 'ring-2 ring-primary text-primary'"
   aria-label="Abrir la app"
   title="Abrir la app"
   data-mobile-app-nav-link
   {{ $attributes->merge(['class' => 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-colors hover:bg-base-200']) }}>
    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>
    </svg>
</a>
