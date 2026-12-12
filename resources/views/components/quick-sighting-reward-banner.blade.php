@props([
    'title' => 'Tu reporte de avistaje puede tener recompensa',
    'plain' => false,
])

@if ($plain)
<details {{ $attributes->merge(['class' => 'group rounded-2xl border border-gray-200 bg-white']) }}>
    <summary class="flex cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-orange-50 text-orange-600" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="m9.653 16.915-.005-.003-.019-.01a20.759 20.759 0 0 1-1.162-.682 22.045 22.045 0 0 1-2.582-1.9C4.045 12.733 2 10.352 2 7.5a4.5 4.5 0 0 1 8-2.828A4.5 4.5 0 0 1 18 7.5c0 2.852-2.044 5.233-3.885 6.82a22.049 22.049 0 0 1-3.744 2.582l-.019.01-.005.003h-.002a.739.739 0 0 1-.69.001l-.002-.001Z" /></svg>
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Recompensa solidaria</p>
                <h3 class="text-base font-semibold text-gray-900">{{ $title }}</h3>
            </div>
        </div>
        <svg class="h-5 w-5 text-gray-400 transition group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
    </summary>

    <div class="space-y-3 border-t border-gray-100 px-5 pb-5 pt-4 text-sm leading-relaxed text-gray-600">
        <p>
            Si la mascota vuelve a su familia gracias a tu reporte, te recompensamos con hasta
            <span class="font-semibold text-gray-900">ARS $50.000</span> en premios: alimentos para mascotas, créditos para destacar una publicación y otros beneficios.
        </p>
        @guest
            <p class="text-gray-500">Es sólo para cuentas registradas.</p>
        @endguest
    </div>
</details>
@else
<details {{ $attributes->merge(['class' => 'group rounded-2xl border border-orange-200/80 bg-gradient-to-r from-amber-50 via-orange-50 to-rose-50 shadow-lg shadow-orange-100/40 transition-all duration-300 open:shadow-xl open:shadow-orange-200/40 dark:border-orange-800/60 dark:from-orange-950/60 dark:via-amber-950/50 dark:to-rose-950/40']) }}>
    <summary class="flex cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-orange-500 text-xl text-white shadow-md shadow-orange-500/30">
                🎁
            </span>
            <div>
                <p class="text-sm uppercase tracking-wide text-orange-600 dark:text-orange-400">Recompensa solidaria</p>
                <h3 class="text-lg font-semibold text-orange-950 dark:text-orange-100">{{ $title }}</h3>
            </div>
        </div>
        <span class="text-sm font-semibold text-orange-700 transition group-open:rotate-180 dark:text-orange-300">▼</span>
    </summary>

    <div class="space-y-3 px-5 pb-5 text-sm text-orange-900 dark:text-orange-100">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-900/50 dark:text-orange-200">
                Solo para usuarios registrados
            </span>
            @auth
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-200">
                    ✅ Estás autenticado
                </span>
            @else
                <span class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    🔒 Iniciá sesión para acceder
                </span>
            @endauth
        </div>
        <p>
            Si la mascota vuelve a su familia gracias a tu reporte, te recompensamos con hasta
            <span class="font-semibold text-orange-700 dark:text-orange-300">ARS $50.000</span> en premios.
        </p>
        <p class="text-orange-800/90 dark:text-orange-200">
            Podés recibir alimentos para mascotas, créditos para destacar tu publicación de mascota extraviada y otros beneficios.
        </p>
        <p class="font-medium text-orange-700 dark:text-orange-300">Tu ayuda vale. Nos cuidamos entre todos.</p>
    </div>
</details>
@endif
