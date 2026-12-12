{{-- Shown for the rest of the tab once the visitor arrives from the phone app. --}}
<div x-data="{
         returnUrl: null,
         dismissed: false,
         init() {
             const captured = @js($capturedReturnUrl);

             if (captured) {
                 sessionStorage.setItem('mm_app_return', captured);
                 sessionStorage.removeItem('mm_app_return_dismissed');
             }

             this.returnUrl = sessionStorage.getItem('mm_app_return');
             this.dismissed = sessionStorage.getItem('mm_app_return_dismissed') === '1';
         },
         dismiss() {
             sessionStorage.setItem('mm_app_return_dismissed', '1');
             this.dismissed = true;
         },
     }"
     x-show="returnUrl && !dismissed"
     x-cloak
     data-mobile-app-return-bar
     class="relative z-[55] flex items-center justify-center gap-3 bg-neutral px-10 py-2 text-sm text-neutral-content">
    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>
    </svg>
    <span>Viniste desde la app</span>
    <a :href="returnUrl" class="font-semibold underline underline-offset-2 hover:no-underline">← Volver a la app</a>

    <button type="button"
            @click="dismiss()"
            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full p-1 text-neutral-content/70 transition-colors hover:bg-white/10 hover:text-neutral-content"
            title="Cerrar"
            aria-label="Cerrar aviso de la app">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>
</div>
