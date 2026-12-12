{{-- First cell of the wall: an empty frame that asks to be filled. Opens the same
     flow as the sticky "Reportar Mascota" bar. --}}
<button type="button"
        data-report-trigger
        class="group relative flex aspect-square flex-col items-center justify-center gap-1.5 overflow-hidden bg-gradient-to-br from-primary/15 via-base-200 to-secondary/15 text-center transition-colors hover:from-primary/25 hover:to-secondary/25 focus:outline-none focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-primary"
        aria-label="Publicar el caso de una mascota perdida, encontrada o avistada">

    <span aria-hidden="true"
          class="pointer-events-none absolute -right-4 -top-4 text-6xl opacity-10 transition-transform duration-500 group-hover:rotate-12 sm:text-8xl">🐾</span>

    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-base-100 text-primary shadow-sm transition-transform duration-200 group-hover:scale-110 sm:h-12 sm:w-12">
        <svg class="h-5 w-5 sm:h-7 sm:w-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
        </svg>
    </span>

    <span class="px-1.5 text-[11px] font-semibold leading-tight sm:text-sm">Publicar tu caso</span>

    <span class="rounded-full bg-success/15 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-success sm:text-[11px]">
        Sin cargo
    </span>

    <span class="hidden px-2 text-[11px] leading-tight text-base-content/60 sm:block">Perdida, encontrada o avistada</span>
</button>
