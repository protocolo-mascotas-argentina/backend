{{-- Reminds families to close their case once the situation changes, so the post comes down and their contact details stop being shown. --}}
<div role="note"
     x-data="{ dismissed: localStorage.getItem('case_update_notice_dismissed') === 'true' }"
     x-show="!dismissed"
     x-cloak
     {{ $attributes->merge(['class' => 'relative flex items-start gap-3 rounded-box border-2 border-red-700 bg-red-600 py-3 pl-4 pr-10 text-sm text-white shadow-lg ring-4 ring-red-600/30 dark:border-red-500 dark:bg-red-700']) }}>
    <svg class="mt-0.5 h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
    </svg>
    <p class="leading-6">
        <span class="font-extrabold uppercase tracking-wide">Importante:</span>
        <span class="font-semibold">¿Ya te reencontraste con tu mascota o cambió la situación de tu caso?</span>
        Actualizá el estado desde la ficha de tu caso. Así damos de baja la publicación y
        <span class="font-bold underline decoration-2 underline-offset-2">tus datos de contacto dejan de estar disponibles</span>.
    </p>

    <button type="button"
            @click="localStorage.setItem('case_update_notice_dismissed', 'true'); dismissed = true"
            class="absolute right-2 top-2 rounded-full p-1 text-white/80 transition-colors hover:bg-white/20 hover:text-white"
            title="Cerrar"
            aria-label="Cerrar">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>
</div>
