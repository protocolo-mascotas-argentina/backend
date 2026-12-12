@props(['status', 'label' => false])

{{-- Marca redonda de una fila de la comparación. El color dice el veredicto y
     el ícono lo repite, para que no dependa sólo de distinguir verde de rojo. --}}
<span class="inline-flex items-center gap-2">
    @switch($status)
        @case('match')
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-success/15 text-success ring-1 ring-inset ring-success/40"
                  title="Coincide">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </span>
            @if ($label)<span class="text-sm text-base-content/70">Coincide</span>@endif
            @break

        @case('near')
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-warning/15 text-warning ring-1 ring-inset ring-warning/40"
                  title="Diferencia chica, esperable">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.75c1.5-2 3-2 4.5 0s3 2 4.5 0 3-2 4.5 0 3 2 4.5 0M3 16.5c1.5-2 3-2 4.5 0s3 2 4.5 0 3-2 4.5 0 3 2 4.5 0" />
                </svg>
            </span>
            @if ($label)<span class="text-sm text-base-content/70">Parecido</span>@endif
            @break

        @case('loose')
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-orange-500/15 text-orange-500 ring-1 ring-inset ring-orange-500/40"
                  title="Diferencia grande, todavía posible">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4.5m0 3.75h.008v.008H12V17.25ZM4.5 19.5h15a1.5 1.5 0 0 0 1.29-2.262l-7.5-12.75a1.5 1.5 0 0 0-2.58 0l-7.5 12.75A1.5 1.5 0 0 0 4.5 19.5Z" />
                </svg>
            </span>
            @if ($label)<span class="text-sm text-base-content/70">Lejos</span>@endif
            @break

        @case('differ')
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-error/15 text-error ring-1 ring-inset ring-error/40"
                  title="No coincide">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </span>
            @if ($label)<span class="text-sm text-base-content/70">No coincide</span>@endif
            @break

        @default
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-base-300/60 text-base-content/50 ring-1 ring-inset ring-base-300"
                  title="Falta el dato en alguna publicación">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                </svg>
            </span>
            @if ($label)<span class="text-sm text-base-content/70">Sin dato</span>@endif
    @endswitch
</span>
