@extends('layouts.admin')

@section('title', 'Similitud de fotos')

@section('content')
    <div class="container mx-auto p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Similitud de fotos</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Comparación foto a foto por embeddings de imagen, en paralelo al motor de coincidencias. Solo se calcula para publicaciones con apoyo solidario y no modifica ningún puntaje.
            </p>
        </div>

        <div class="mb-6">
            @include('admin._flash')
        </div>

        @unless($enabled)
            <div class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800 dark:border-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                La similitud de fotos está deshabilitada (<code class="font-mono">PHOTO_SIMILARITY_ENABLED</code>). Se muestran los resultados ya calculados.
            </div>
        @endunless

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            @foreach([
                ['label' => 'Pares comparados', 'value' => $stats['pairs']],
                ['label' => 'Fotos con embedding', 'value' => $stats['embedded']],
                ['label' => 'Fotos descartadas (sin mascota visible)', 'value' => $stats['rejected']],
                ['label' => 'Tokens de embeddings', 'value' => $stats['tokens']],
            ] as $card)
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
                    <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($card['value']) }}</div>
                </div>
            @endforeach
        </div>

        @if($stats['views'] !== [])
            <div class="mb-6 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-gray-500 dark:text-gray-400">Ángulos:</span>
                @foreach($stats['views'] as $view)
                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-3 py-1 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ $view['label'] }} <span class="font-semibold">{{ number_format($view['total']) }}</span>
                    </span>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.photo-similarity.trigger') }}" class="mb-6 flex flex-wrap items-end gap-4 bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            @csrf
            <div class="w-full text-sm text-gray-600 dark:text-gray-400">
                Calcular manualmente para una mascota, aunque su publicación no tenga apoyos o no esté activa. Las fotos ya procesadas no se vuelven a cobrar.
            </div>
            <label class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                Mascota (MMN)
                <input type="text" name="pet" required placeholder="MMN 1559" value="{{ old('pet') }}"
                       class="w-40 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
            </label>
            <button type="submit" @disabled(! $enabled)
                    class="px-4 py-2 rounded-md bg-orange-600 text-white text-sm font-medium hover:bg-orange-700 disabled:cursor-not-allowed disabled:opacity-50">
                Calcular similitud
            </button>
        </form>

        <form method="GET" action="{{ route('admin.photo-similarity.full') }}" class="mb-6 flex flex-wrap items-end gap-4 bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            <div class="w-full text-sm text-gray-600 dark:text-gray-400">
                Búsqueda completa: compara una mascota contra todas las fotos indexadas, sin filtrar por especie, sexo, zona ni fechas, para encontrar coincidencias perdidas por datos mal cargados.
            </div>
            <label class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                Mascota (MMN)
                <input type="text" name="pet" required placeholder="MMN 1559" value="{{ $filters['pet'] }}"
                       class="w-40 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
            </label>
            <button type="submit" class="px-4 py-2 rounded-md bg-orange-600 text-white text-sm font-medium hover:bg-orange-700">
                Búsqueda completa
            </button>
        </form>

        <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-3">
                Últimas ejecuciones{{ $filters['post'] !== null ? ' de esta mascota' : '' }}
            </h2>
            @if($runs === [])
                <p class="text-sm text-gray-500 dark:text-gray-400">Todavía no hay ejecuciones registradas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Cuándo</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Mascota</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Origen</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs">Resultado</th>
                                <th class="py-2 pr-4 font-medium uppercase text-xs text-right">Pares</th>
                                <th class="py-2 font-medium uppercase text-xs text-right">Fotos nuevas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($runs as $run)
                                <tr class="border-b border-gray-100 dark:border-gray-700/50 align-top">
                                    <td class="py-2 pr-4 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $run['when'] }}</td>
                                    <td class="py-2 pr-4 text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $run['kind'] }} · MMN {{ $run['pet'] ?? '?' }}</td>
                                    <td class="py-2 pr-4 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ $run['source'] }}@if($run['by']) · {{ $run['by'] }}@endif
                                    </td>
                                    <td class="py-2 pr-4">
                                        <span title="{{ $run['hint'] }}" @class([
                                            'inline-block px-2 py-0.5 rounded text-xs font-medium',
                                            'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' => $run['tone'] === 'success',
                                            'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' => $run['tone'] === 'info',
                                            'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' => $run['tone'] === 'muted',
                                            'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' => $run['tone'] === 'danger',
                                        ])>{{ $run['status'] }}</span>
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $run['hint'] }}</div>
                                        @if($run['error'])
                                            <div class="mt-1 text-xs text-red-700 dark:text-red-300 font-mono break-all">{{ $run['error'] }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-4 text-right text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $run['pairs_scored'] }} / {{ $run['pairs_total'] }}</td>
                                    <td class="py-2 text-right text-gray-800 dark:text-gray-200">{{ $run['photos_embedded'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.photo-similarity.index') }}" class="mb-6 flex flex-wrap items-end gap-4 bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            <label class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                Similitud mínima (%)
                <input type="number" name="min" min="0" max="100" value="{{ $filters['min'] }}"
                       class="w-28 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
            </label>
            <label class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                Mascota (MMN)
                <input type="text" name="pet" placeholder="MMN 1559" value="{{ $filters['pet'] }}"
                       class="w-40 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
            </label>
            <label class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                Contraparte
                <select name="kind" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
                    <option value="all" @selected($filters['kind'] === 'all')>Todas</option>
                    <option value="found" @selected($filters['kind'] === 'found')>Encontrados</option>
                    <option value="seen" @selected($filters['kind'] === 'seen')>Avistados</option>
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-300">
                Orden
                <select name="sort" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
                    <option value="score" @selected($filters['sort'] === 'score')>Mayor similitud</option>
                    <option value="recent" @selected($filters['sort'] === 'recent')>Más recientes</option>
                </select>
            </label>
            <button type="submit" class="px-4 py-2 rounded-md bg-orange-600 text-white text-sm font-medium hover:bg-orange-700">Filtrar</button>
            @if($filters['post'] !== null)
                <a href="{{ route('admin.photo-similarity.index') }}" class="px-4 py-2 text-sm text-gray-600 dark:text-gray-400 hover:text-orange-600 dark:hover:text-orange-400">Quitar filtros</a>
            @endif
        </form>

        @if($rows->isEmpty())
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                @if($filters['post'] !== null)
                    No hay pares con similitud de fotos calculada para esa mascota.
                @else
                    Todavía no hay pares con similitud de fotos calculada.
                @endif
            </div>
        @else
            <div class="flex flex-col gap-4">
                @foreach($rows as $row)
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 flex flex-col gap-4 md:flex-row md:items-center">
                        @foreach([$row['lost'], $row['counterpart']] as $side)
                            <div class="flex items-center gap-3 md:w-2/5 {{ $loop->first ? 'md:order-1' : 'md:order-3' }}">
                                @if($side['photo_url'])
                                    <img src="{{ $side['photo_url'] }}" alt="{{ $side['title'] }}" loading="lazy"
                                         class="h-24 w-24 flex-none rounded-md object-cover bg-gray-100 dark:bg-gray-900">
                                @else
                                    <div class="h-24 w-24 flex-none rounded-md bg-gray-100 dark:bg-gray-900 flex items-center justify-center text-center text-xs text-gray-400 dark:text-gray-500 p-2">
                                        Foto no disponible
                                    </div>
                                @endif
                                <div class="min-w-0 text-sm">
                                    @if($side['profile_url'])
                                        <a href="{{ $side['profile_url'] }}" target="_blank" class="font-semibold text-gray-900 dark:text-gray-100 hover:text-orange-600 dark:hover:text-orange-400">{{ $side['title'] }}</a>
                                    @else
                                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $side['title'] }}</span>
                                    @endif
                                    <div class="text-gray-500 dark:text-gray-400">{{ $side['reference'] }}</div>
                                    <div class="text-gray-500 dark:text-gray-400">Ángulo: {{ $side['view'] }}</div>
                                    <div class="text-gray-500 dark:text-gray-400">{{ $side['supports'] }} apoyos</div>
                                </div>
                            </div>
                        @endforeach

                        <div class="md:order-2 md:w-1/5 flex flex-col items-center gap-1 text-center">
                            <span @class([
                                'inline-flex items-center rounded-full px-3 py-1 text-lg font-bold',
                                'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' => $row['tone'] === 'high',
                                'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300' => $row['tone'] === 'medium',
                                'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' => $row['tone'] === 'low',
                            ])>{{ $row['score'] }}%</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">fotos ({{ $row['compared_pairs'] }} pares)</span>
                            @if($row['same_view_score'] !== null)
                                <span class="text-xs text-gray-500 dark:text-gray-400">Mismo ángulo: {{ $row['same_view_score'] }}% ({{ $row['same_view_pairs'] }})</span>
                            @endif
                            @if($row['engine_match'] !== null)
                                @if($row['engine_url'])
                                    <a href="{{ $row['engine_url'] }}" class="text-xs text-orange-600 dark:text-orange-400 hover:underline">Motor: {{ $row['engine_match'] }}%</a>
                                @else
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Motor: {{ $row['engine_match'] }}%</span>
                                @endif
                            @endif
                            <span class="text-xs text-gray-400 dark:text-gray-500">{{ $row['updated'] }}</span>
                            @if($enabled && $row['lost_pet_reference'])
                                <form method="POST" action="{{ route('admin.photo-similarity.trigger') }}">
                                    @csrf
                                    <input type="hidden" name="pet" value="{{ $row['lost_pet_reference'] }}">
                                    <button type="submit" class="text-xs text-orange-600 dark:text-orange-400 hover:underline">Recalcular</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
@endsection
