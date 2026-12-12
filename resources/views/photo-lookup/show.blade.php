@extends('layouts.landing')

@section('title', 'Resultados de tu búsqueda por foto - Misión Mascota')

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-3xl">
        <div class="text-center">
            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Beta</span>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">Tu búsqueda por foto</h1>
        </div>

        @if ($lookup->hasImages())
            <div class="mt-6 flex justify-center gap-2">
                @foreach ($lookup->images as $index => $path)
                    <img src="{{ route('photo-lookup.image', [$lookup, $index]) }}" alt="Foto que subiste"
                         class="h-20 w-20 rounded-lg object-cover ring-1 ring-gray-200 dark:ring-gray-700">
                @endforeach
            </div>
        @endif

        @if ($lookup->sourceLink())
            <p class="mt-3 text-center text-sm text-gray-600 dark:text-gray-400">
                Foto tomada de
                <a href="{{ $lookup->source_url }}" target="_blank" rel="noopener noreferrer nofollow"
                   class="break-all font-semibold text-indigo-600 hover:underline dark:text-indigo-400">{{ $lookup->sourceLink() }}</a>
            </p>
        @endif

        @if (! $lookup->status->isFinished())
            <div class="mt-10 text-center"
                 x-data="{ poll() { fetch(@js(route('photo-lookup.status', $lookup)), { headers: { 'Accept': 'application/json' } }).then(r => r.json()).then(d => d.finished ? window.location.reload() : setTimeout(() => this.poll(), 3000)).catch(() => setTimeout(() => this.poll(), 5000)); } }"
                 x-init="setTimeout(() => poll(), 2000)">
                <svg class="mx-auto h-10 w-10 animate-spin text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <p class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">Estamos comparando tus fotos…</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Suele tardar menos de un minuto. No hace falta que recargues la página.</p>
            </div>
        @elseif ($lookup->status === \App\Enums\PhotoLookupStatus::NoPetVisible)
            <div class="mt-10 rounded-xl border border-amber-200 bg-amber-50 p-6 text-center dark:border-amber-800 dark:bg-amber-950/40">
                <p class="text-lg font-bold text-gray-900 dark:text-white">No pudimos ver una mascota en tus fotos</p>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Probá con fotos donde el animal se vea entero, enfocado y sin texto encima. Esta búsqueda no se descuenta.</p>
                <a href="{{ route('photo-lookup.create') }}" class="mt-4 inline-block rounded-lg bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">Probar con otras fotos</a>
            </div>
        @elseif ($lookup->status === \App\Enums\PhotoLookupStatus::Failed)
            <div class="mt-10 rounded-xl border border-red-200 bg-red-50 p-6 text-center dark:border-red-800 dark:bg-red-950/40">
                <p class="text-lg font-bold text-gray-900 dark:text-white">No pudimos completar la búsqueda</p>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Fue un problema nuestro. Esta búsqueda no se descuenta, podés volver a intentar.</p>
                <a href="{{ route('photo-lookup.create') }}" class="mt-4 inline-block rounded-lg bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">Volver a intentar</a>
            </div>
        @else
            @if ($results->isNotEmpty())
                <p class="mt-8 text-center text-gray-700 dark:text-gray-300">
                    Encontramos {{ $results->count() }} {{ $results->count() === 1 ? 'publicación con fotos parecidas' : 'publicaciones con fotos parecidas' }}.
                </p>

                <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach ($results as $result)
                        <a href="{{ $result['url'] }}" class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                            <div class="relative aspect-square bg-gray-100 dark:bg-gray-700">
                                @if ($result['thumbnail'])
                                    <img src="{{ $result['thumbnail'] }}" alt="{{ $result['reference'] }}" loading="lazy" class="h-full w-full object-cover">
                                @else
                                    <div class="flex h-full items-center justify-center text-4xl" aria-hidden="true">🐾</div>
                                @endif
                                <span @class([
                                    'absolute left-2 top-2 rounded-full px-2 py-0.5 text-xs font-bold text-white',
                                    'bg-red-600' => $result['kind'] === 'lost',
                                    'bg-green-600' => $result['kind'] === 'found',
                                    'bg-sky-600' => $result['kind'] === 'seen',
                                ])>{{ $result['kindLabel'] }}</span>
                            </div>
                            <div class="p-3">
                                <p class="text-sm font-semibold text-gray-900 group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-300">{{ $result['reference'] }}</p>
                                @if ($result['zone'])
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $result['zone'] }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($results->count() < $fewResultsThreshold)
                <div class="mt-8 rounded-xl border border-indigo-200 bg-indigo-50 p-6 text-center dark:border-indigo-800 dark:bg-indigo-950/40">
                    <p class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $results->isEmpty() ? 'No encontramos coincidencias todavía' : 'Seguimos buscando' }}
                    </p>
                    <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                        Todos los días se suman publicaciones nuevas. Seguimos atentos y, si aparece algo parecido, podemos avisarte por las notificaciones de tu cuenta.
                        Publicá tu caso así la comunidad también lo ve.
                    </p>
                </div>
            @endif

            @if ($isOwner)
                <div class="mt-8 rounded-xl bg-gray-50 p-6 text-center dark:bg-gray-800">
                    <p class="text-lg font-bold text-gray-900 dark:text-white">Reportá tu caso</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Usamos las fotos y los datos que ya cargaste, así no empezás de cero.</p>
                    <div class="mt-4 flex flex-col justify-center gap-3 sm:flex-row">
                        <a href="{{ route('photo-lookup.handoff', [$lookup, 'perdido']) }}" class="rounded-lg bg-red-600 px-5 py-3 text-sm font-bold text-white hover:bg-red-700">Perdí a mi mascota</a>
                        <a href="{{ route('photo-lookup.handoff', [$lookup, 'encontrado']) }}" class="rounded-lg bg-green-600 px-5 py-3 text-sm font-bold text-white hover:bg-green-700">Encontré una mascota</a>
                    </div>
                </div>

                @if ($remaining !== null)
                    <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
                        @if ($remaining === 0)
                            Ya usaste tus búsquedas por foto de este mes.
                        @else
                            Te {{ $remaining === 1 ? 'queda 1 búsqueda' : 'quedan '.$remaining.' búsquedas' }} por foto este mes.
                        @endif
                    </p>
                @endif
            @endif
        @endif
    </div>
</main>
@endsection
