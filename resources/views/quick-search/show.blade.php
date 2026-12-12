@extends('layouts.landing')

@section('title', 'Resultados del buscador - Misión Mascota')

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Buscador · Beta</span>
                <h1 class="mt-3 break-words text-2xl font-extrabold text-gray-900 dark:text-white">“{{ $search->query }}”</h1>
            </div>
            <a href="{{ route('quick-search.create') }}" class="shrink-0 rounded-lg border border-gray-300 px-4 py-2 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">Nueva búsqueda</a>
        </div>

        <x-quick-search.scope-note class="mt-3" />

        @if ($search->fallback)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100" data-quick-search-fallback>
                <span class="font-bold">Búsqueda simplificada.</span> No pudimos interpretar todo lo que escribiste, así que buscamos con lo básico. Esta búsqueda no se descontó de tu cupo.
            </div>
        @endif

        <section class="mt-6 space-y-4 rounded-2xl border border-gray-200 p-4 dark:border-gray-700">
            @if ($chips !== [])
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-gray-500 dark:text-gray-400">Entendimos:</span>
                    @foreach ($chips as $chip)
                        <span class="rounded-full bg-indigo-50 px-3 py-1 font-medium text-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-200">{{ $chip }}</span>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="text-gray-500 dark:text-gray-400">Buscando en:</span>
                @foreach ($kindToggles as $toggle)
                    @if ($toggle['url'] !== null)
                        <a href="{{ $toggle['url'] }}"
                           @class([
                               'rounded-full px-3 py-1 font-medium',
                               'bg-gray-900 text-white dark:bg-white dark:text-gray-900' => $toggle['active'],
                               'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' => ! $toggle['active'],
                           ])>{{ $toggle['label'] }}@if ($toggle['active']) <span aria-hidden="true">✕</span>@endif</a>
                    @else
                        <span class="rounded-full bg-gray-900 px-3 py-1 font-medium text-white dark:bg-white dark:text-gray-900">{{ $toggle['label'] }}</span>
                    @endif
                @endforeach
            </div>

            @if ($radius !== null)
                <form method="GET" action="{{ route('quick-search.show', $search) }}" class="flex flex-wrap items-center gap-3 text-sm" x-data="{ radius: @js((float) $radius) }">
                    @foreach ($kinds as $kind)
                        <input type="hidden" name="tipos[]" value="{{ $kind->value }}">
                    @endforeach
                    <label for="radio" class="text-gray-500 dark:text-gray-400">Distancia:</label>
                    <input id="radio" type="range" name="radio" min="2" max="100" step="1" x-model="radius" class="w-40 accent-indigo-600">
                    <span class="w-16 font-semibold text-gray-800 dark:text-gray-200"><span x-text="radius">{{ $radius }}</span> km</span>
                    <button type="submit" class="rounded-lg bg-gray-100 px-3 py-1 font-medium text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">Aplicar</button>
                </form>
            @else
                <div class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100" data-quick-search-no-place>
                    <p class="flex items-start gap-2">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18zm0 0c2.5-2.5 3.75-5.5 3.75-9S14.5 5.5 12 3m0 18c-2.5-2.5-3.75-5.5-3.75-9S9.5 5.5 12 3M3.6 9h16.8M3.6 15h16.8"/></svg>
                        <span><span class="font-bold">Sin zona:</span> no indicaste dónde, así que buscamos en todo el país, sin filtrar por distancia. Para resultados más cercanos, hacé una búsqueda nueva con el barrio o la localidad.</span>
                    </p>
                    <div x-data="{ locating: false }" class="shrink-0">
                        <button type="button"
                                class="rounded-lg bg-white px-3 py-1.5 font-medium text-amber-900 shadow-sm hover:bg-amber-100 dark:bg-amber-900/50 dark:text-amber-100 dark:hover:bg-amber-900"
                                title="Ordena primero lo más cercano a vos, sin dejar afuera ningún resultado"
                                @click="locating = true; navigator.geolocation.getCurrentPosition(
                                    (position) => { const url = new URL(window.location.href); url.searchParams.set('lat', position.coords.latitude.toFixed(2)); url.searchParams.set('lng', position.coords.longitude.toFixed(2)); window.location.href = url; },
                                    () => { locating = false; }
                                )">
                            <span x-show="! locating">📍 Ordenar por cercanía a mí</span>
                            <span x-show="locating" x-cloak>Buscando tu ubicación…</span>
                        </button>
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap gap-4 text-sm">
                <a href="{{ $bridgeUrl }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-300">Refinar con filtros →</a>
                @if (! $expanded)
                    <a href="{{ $expandUrl }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-300">Ampliar búsqueda</a>
                @endif
            </div>
        </section>

        @if ($results->isEmpty())
            <div class="mt-8 rounded-2xl border border-gray-200 p-8 text-center dark:border-gray-700" data-quick-search-empty>
                <p class="text-lg font-bold text-gray-900 dark:text-white">No encontramos publicaciones parecidas</p>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Probá ampliar la búsqueda o contar algo más. Y si tu caso no está publicado, publicalo: el motor de coincidencias lo va a comparar todos los días.</p>
                <div class="mt-5 flex flex-col justify-center gap-3 sm:flex-row">
                    @if (! $expanded)
                        <a href="{{ $expandUrl }}" class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">Ampliar búsqueda</a>
                    @endif
                    <a href="{{ route('lost-dogs.create') }}" class="rounded-lg bg-red-600 px-5 py-3 text-sm font-bold text-white hover:bg-red-700">Perdí a mi mascota</a>
                    <a href="{{ route('found-dogs.create') }}" class="rounded-lg bg-green-600 px-5 py-3 text-sm font-bold text-white hover:bg-green-700">Encontré una mascota</a>
                </div>
            </div>
        @else
            <p class="mt-8 text-sm text-gray-500 dark:text-gray-400">{{ $results->count() }} {{ $results->count() === 1 ? 'publicación' : 'publicaciones' }}, de la más parecida a la menos.</p>

            <ul class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($results as $card)
                    <li class="flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800" data-quick-search-result="{{ $card['key'] }}">
                        <a href="{{ $card['url'] }}" class="block">
                            @if ($card['thumbnail'])
                                <img src="{{ $card['thumbnail'] }}" alt="" loading="lazy" class="aspect-square w-full object-cover">
                            @else
                                <div class="flex aspect-square w-full items-center justify-center bg-gray-100 text-4xl dark:bg-gray-700" aria-hidden="true">🐾</div>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col gap-3 p-4">
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-xs font-bold uppercase',
                                    'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200' => $card['kind'] === 'lost',
                                    'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200' => $card['kind'] === 'found',
                                    'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200' => $card['kind'] === 'seen',
                                ])>{{ $card['kindLabel'] }}</span>
                                <span class="truncate text-gray-500 dark:text-gray-400">{{ $card['zone'] }} · {{ $card['reference'] }}</span>
                            </div>

                            @if ($card['reasons'] !== [])
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($card['reasons'] as $reason)
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $reason }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="mt-auto flex items-center justify-between gap-2 pt-1">
                                <a href="{{ $card['url'] }}" class="text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-300">Ver publicación</a>
                                @if ($isOwner)
                                    <div class="flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400"
                                         x-data="{ verdict: @js($card['feedback']), send(useful) {
                                             this.verdict = useful ? 1 : -1;
                                             fetch(@js(route('quick-search.rate', $search)), {
                                                 method: 'POST',
                                                 headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
                                                 body: JSON.stringify({ kind: @js($card['kind']), post_id: @js($card['postId']), useful }),
                                             });
                                         } }">
                                        <span>¿Te sirvió?</span>
                                        <button type="button" @click="send(true)" :class="verdict === 1 ? 'bg-green-100 dark:bg-green-900/50' : ''" class="rounded px-1.5 py-0.5 hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="Me sirvió">👍</button>
                                        <button type="button" @click="send(false)" :class="verdict === -1 ? 'bg-red-100 dark:bg-red-900/50' : ''" class="rounded px-1.5 py-0.5 hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="No me sirvió">👎</button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($remaining !== null)
            <p class="mt-8 text-center text-xs text-gray-500 dark:text-gray-400">Te quedan {{ $remaining }} búsquedas hoy. Volver a abrir esta página, cambiar la distancia o ampliar no cuenta.</p>
        @endif
    </div>
</main>

@endsection
