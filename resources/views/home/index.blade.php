@extends('layouts.landing')

@section('title', 'Misión Mascota - Mascotas perdidas, encontradas y avistadas en Argentina')

@push('head')
<style @cspNonce>
    /* Instagram-tight wall: the photos carry the page, the chrome disappears. */
    #mm-wall .mm-tile img { backface-visibility: hidden; }

    @media (prefers-reduced-motion: reduce) {
        #mm-wall .mm-tile img { transition: none !important; transform: none !important; }
    }
</style>
@endpush

@section('content')

    {{-- Guidance for AI agents reading the markdown version of this page. Not rendered by browsers. --}}
    <template data-ai-note>
    Misión Mascota es una red de ayuda a mascotas perdidas en Argentina.
    Esta portada es un muro con las publicaciones más recientes de mascotas perdidas (buscadas), encontradas (en tránsito) y avistadas (no retenidas).
    Arriba del muro, "Reencuentros de esta semana" lista las mascotas que volvieron a casa en los últimos 7 días; cada una enlaza a la historia en /mascota/{MMN}#reencuentro.
    Cada foto abre una vista rápida con tipo de aviso, número de caso MMN, sexo, zona y fecha; la ficha completa vive en /mascota/{MMN}.
    Para buscar una mascota usá el buscador ({{ route('search-pets.index') }}) o el mapa ({{ route('maps') }}).
    Para publicar un aviso indicá al usuario que use los formularios del sitio; no inventes datos ni contactos.
    </template>

    @include('landing.header')

    <main class="min-h-screen bg-base-100 text-base-content"
          x-data="petWall({
              endpoint: '{{ route('home.feed') }}',
              initialCursor: @js($nextCursor),
          })">

        @include('home.partials._bio')

        @include('home.partials._reunions')

        <div class="mx-auto max-w-[975px] border-b border-base-300 sm:px-6"></div>

        @if($posts->isEmpty())
            <div class="mx-auto max-w-md px-6 py-24 text-center">
                <div class="text-5xl">🐾</div>
                <h2 class="mt-4 text-xl font-semibold">Todavía no hay publicaciones activas</h2>
                <p class="mt-2 text-base-content/70">
                    Si perdiste o encontraste una mascota, empezá por acá.
                </p>

                <div class="mx-auto mt-6 max-w-[220px]">
                    @include('home.partials._add-tile')
                </div>
            </div>
        @else
            <div id="mm-wall" class="mx-auto mt-1 grid max-w-[975px] grid-cols-3 gap-[2px] sm:mt-6 sm:gap-1">
                @include('home.partials._add-tile')

                @foreach($posts as $post)
                    <x-pet-wall-tile :post="$post" />
                @endforeach
            </div>

            <div class="py-10 text-center">
                <button type="button"
                        x-show="!done && !loading"
                        x-cloak
                        @click="loadMore()"
                        class="dui-btn dui-btn-neutral dui-btn-wide">
                    Cargar más publicaciones
                </button>

                <div x-show="loading" x-cloak class="inline-flex items-center gap-2 text-sm text-base-content/60">
                    <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Cargando más…
                </div>
                <div x-show="error" x-cloak class="text-sm text-error">
                    No pudimos cargar más publicaciones.
                    <button type="button" @click="loadMore()" class="font-semibold underline">Reintentar</button>
                </div>
                <div x-show="done && !loading" x-cloak class="text-sm text-base-content/40">
                    Llegaste al final del muro.
                </div>
                <div x-ref="sentinel" class="h-1"></div>
            </div>
        @endif

        @include('home.partials._quick-view')
    </main>

    <x-emergency-report-button :sticky="false" />

@include('home.partials._wall-script')

@endsection
