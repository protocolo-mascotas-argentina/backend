<section id="apoyo" data-nav="App" class="post-card dui-card flex flex-col gap-4 border border-base-300 bg-base-100 p-4">
    <a
        href="{{ route('seguimiento.pet', ['petId' => $pet->id]) }}"
        class="flex items-center gap-3 rounded-xl border border-info/30 bg-info/10 p-4 transition hover:bg-info/20"
    >
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-info text-info-content">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" /></svg>
        </span>
        <div class="min-w-0">
            <p class="text-sm font-semibold text-base-content">App de Seguimiento</p>
            <p class="text-xs text-base-content/70">Novedades, coincidencias y estado del caso en una vista para celular.</p>
        </div>
    </a>

</section>
