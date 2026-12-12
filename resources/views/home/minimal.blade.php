@extends('layouts.bare')

@push('head')
@include('layouts._theme-script')
@include('layouts._agent_discovery')
<style @cspNonce>
    #mm-wall .mm-tile img { backface-visibility: hidden; }

    @media (prefers-reduced-motion: reduce) {
        #mm-wall .mm-tile img { transition: none !important; transform: none !important; }
    }
</style>
@endpush

@section('content')

    <x-mobile-app.return-bar />

    {{-- Guidance for AI agents reading the markdown version of this page. Not rendered by browsers. --}}
    <template data-ai-note>
    Misión Mascota es una red de ayuda a mascotas perdidas en Argentina.
    Esta portada es solo un muro con las publicaciones más recientes de mascotas perdidas (buscadas), encontradas (en tránsito) y avistadas (no retenidas).
    Cada ficha completa vive en /mascota/{MMN}. Para seguir los casos, usá la app de Misión Mascota (botón arriba del muro). El resto del sitio empieza en {{ route('home.full') }}.
    No inventes datos ni contactos.
    </template>

    <main class="min-h-screen bg-base-100 text-base-content"
          x-data="petWall({
              endpoint: '{{ route('home.feed') }}',
              initialCursor: @js($nextCursor),
              front: true,
              empty: @js($isEmpty),
              nearby: @js($filters->nearby),
          })"
          @wall-filters-changed="nearby = $event.detail.nearby; reload()">

        <header class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50 to-base-100 dark:from-base-200">
            <nav class="mx-auto flex max-w-[975px] items-center justify-center px-6 pt-6 md:justify-start">
                <a href="{{ route('home.full') }}" aria-label="Misión Mascota">
                    <img src="{{ asset('/img/logo/misionmascota-logo-horizontal.png') }}"
                         class="h-9"
                         alt="Misión Mascota">
                </a>
            </nav>

            <div class="mx-auto grid max-w-[975px] items-center gap-12 px-6 pb-14 pt-10 sm:pb-20 md:grid-cols-[1.15fr_1fr] md:gap-8 md:pt-6">
                <div class="flex flex-col items-center text-center md:items-start md:text-left">
                    <h1 class="text-[2rem] font-extrabold leading-[1.08] tracking-tight sm:text-5xl md:text-[2.6rem] lg:text-5xl">
                        <span class="block">Avisos de mascotas,</span>
                        <span class="block text-primary">compartidos entre vecinos.</span>
                    </h1>

                    <div class="mt-8 flex flex-col items-center gap-4 sm:flex-row md:items-center">
                        <x-mobile-app.cta variant="hero" />

                        <a href="#casos"
                           class="inline-flex items-center gap-1.5 text-sm font-semibold text-base-content/70 transition hover:text-base-content">
                            Ver avisos activos
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-6-6 6 6 6-6"/>
                            </svg>
                        </a>
                    </div>

                    <p class="mt-6 inline-flex items-center gap-1.5 text-xs text-base-content/60" data-open-source>
                        <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0 0 16 8c0-4.42-3.58-8-8-8Z"/>
                        </svg>
                        <span>La app y el sitio son de código abierto ·
                            <a href="{{ route('developers.index') }}"
                               class="font-semibold underline-offset-2 hover:text-base-content hover:underline">Desarrolladores</a></span>
                    </p>
                </div>

                <x-mobile-app.showcase class="mx-auto w-60 sm:w-64" />
            </div>
        </header>

        <div id="casos" class="mx-auto flex max-w-[975px] scroll-mt-4 flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 pb-3 pt-2 sm:px-0">
            <h2 class="text-lg font-bold tracking-tight">Avisos activos de la comunidad</h2>

            @if($showFilters)
                @include('home.partials._wall-filters')
            @endif
        </div>

        @if(! $showFilters)
            <p class="px-6 py-24 text-center text-base-content/60">Todavía no hay publicaciones activas.</p>
        @else
            <div id="mm-recent" :class="{ 'opacity-50': reloading }" class="transition-opacity">
                @include('home.partials._recent-sightings', ['sightings' => $sightings])
            </div>

            <div id="mm-wall" :class="{ 'opacity-50': reloading }" class="mx-auto grid max-w-[975px] grid-cols-3 gap-[2px] transition-opacity sm:gap-1">
                @foreach($posts as $post)
                    <x-pet-wall-tile :post="$post" />
                @endforeach
            </div>

            <div x-show="empty" @if(! $isEmpty) x-cloak @endif class="px-6 py-20 text-center text-base-content/60" data-wall-empty>
                <p x-text="nearby ? 'No hay avisos activos cerca tuyo.' : 'No hay avisos activos de esta especie.'">{{ $filters->nearby ? 'No hay avisos activos cerca tuyo.' : 'No hay avisos activos de esta especie.' }}</p>
                <button type="button" @click="$dispatch('wall-filters-widen')" class="mt-2 text-sm font-semibold text-primary underline-offset-2 hover:underline">
                    Ver todos
                </button>
            </div>

            <div class="py-10 text-center">
                <button type="button"
                        x-show="!done && !loading"
                        x-cloak
                        @click="loadMore()"
                        class="dui-btn dui-btn-ghost">
                    Ver más
                </button>
                <div x-show="loading" x-cloak class="text-sm text-base-content/60">Cargando…</div>
                <div x-show="error" x-cloak class="text-sm text-error">
                    No pudimos cargar más.
                    <button type="button" @click="loadMore()" class="font-semibold underline">Reintentar</button>
                </div>
                <div x-ref="sentinel" class="h-1"></div>
            </div>
        @endif

        @include('home.partials._quick-view')
    </main>

@include('home.partials._wall-script')

@endsection
