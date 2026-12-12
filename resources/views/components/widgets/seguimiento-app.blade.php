@props([
    'petId' => null,
    'title' => 'App de Seguimiento',
    'description' => 'Revisa novedades, coincidencias y estado del caso desde una vista rapida para celular o escritorio.',
])

@php
    $seguimientoUrl = $petId ? route('seguimiento.pet', $petId) : route('seguimiento.index');
@endphp

<section {{ $attributes->merge(['class' => 'bg-white dark:bg-gray-900']) }}>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <div class="overflow-hidden rounded-2xl border border-cyan-200 bg-gradient-to-r from-cyan-50 via-sky-50 to-indigo-50 shadow-sm dark:border-cyan-900 dark:from-cyan-950/70 dark:via-sky-950/60 dark:to-indigo-950/60">
            <div class="flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl">
                    <p class="inline-flex items-center rounded-full bg-cyan-600 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-white">Seguimiento</p>
                    <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">{{ $title }}</h2>
                    <p class="mt-3 text-sm text-slate-700 dark:text-slate-300 sm:text-base">{{ $description }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-3 text-xs font-medium text-slate-600 dark:text-slate-300 sm:text-sm">
                        <span class="inline-flex items-center gap-1">Actualizaciones del caso</span>
                        <span class="inline-flex items-center gap-1">Coincidencias y avistajes</span>
                        <span class="inline-flex items-center gap-1">Enlace directo compartible</span>
                    </div>
                </div>

                <div class="lg:shrink-0">
                    <a
                        href="{{ $seguimientoUrl }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cyan-600 px-6 py-3 text-base font-semibold text-white transition hover:bg-cyan-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-600 lg:w-auto"
                    >
                        Abrir seguimiento
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 10a1 1 0 011-1h9.586L11.293 6.707a1 1 0 111.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 11-1.414-1.414L13.586 11H4a1 1 0 01-1-1z" clip-rule="evenodd" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
