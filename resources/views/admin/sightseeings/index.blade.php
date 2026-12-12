@extends('layouts.dashboard')

@section('title', ($type === 'comparisons' ? 'Motor de comparaciones' : 'Motor de avistajes').' - Misión Mascota')

@section('heading', 'Motor de '.($type === 'comparisons' ? 'comparaciones' : 'avistajes'))
@section('subheading', $type === 'comparisons' ? 'Perdidos vs encontrados — visualización y depuración del procesamiento' : 'Perdidos vs avistados — visualización y depuración del procesamiento')

@section('content')
    @include('admin._flash')

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.sightseeings.index', array_filter(['type' => 'sightseeings', 'filter' => $filter])) }}"
                   @class(['dui-btn dui-btn-sm', 'dui-btn-primary' => $type === 'sightseeings', 'dui-btn-ghost' => $type !== 'sightseeings'])>
                    Avistajes
                </a>
                <a href="{{ route('admin.sightseeings.index', array_filter(['type' => 'comparisons', 'filter' => $filter])) }}"
                   @class(['dui-btn dui-btn-sm', 'dui-btn-primary' => $type === 'comparisons', 'dui-btn-ghost' => $type !== 'comparisons'])>
                    Comparaciones
                </a>
            </div>

            <form method="GET" action="{{ route('admin.sightseeings.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="hidden" name="sort" value="{{ $sortBy }}">
                <input type="hidden" name="dir" value="{{ $sortDir }}">
                <select name="per_page" data-autosubmit
                        class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Pares"
            :value="number_format($stats['total'])"
            hint="Total generados"
            icon="sparkles"
            tone="primary" />

        <x-dashboard.stat
            label="Alta coincidencia"
            :value="number_format($stats['high'])"
            :hint="'Match ≥ '.$engine['threshold'].'%'"
            icon="check"
            tone="success" />

        <x-dashboard.stat
            label="Perdidos activos"
            :value="number_format($stats['active_lost_pets'])"
            hint="Publicaciones en curso"
            icon="search"
            tone="info" />

        <x-dashboard.stat
            :label="($type === 'comparisons' ? 'Encontrados' : 'Avistados').' activos'"
            :value="number_format($stats['active_other_pets'])"
            hint="Publicaciones en curso"
            icon="eye"
            tone="secondary" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 p-4 sm:p-5">
            <a href="{{ route('admin.sightseeings.index', ['type' => $type]) }}"
               @class(['dui-btn dui-btn-xs', 'dui-btn-primary' => ! $filter, 'dui-btn-ghost' => (bool) $filter])>
                Todos <span class="opacity-70">({{ number_format($stats['total']) }})</span>
            </a>

            @foreach ($availableFilters as $filterKey => $filterLabel)
                <a href="{{ route('admin.sightseeings.index', ['type' => $type, 'filter' => $filterKey]) }}"
                   @class(['dui-btn dui-btn-xs', 'dui-btn-primary' => $filter === $filterKey, 'dui-btn-ghost' => $filter !== $filterKey])>
                    {{ $filterLabel }}
                    <span class="opacity-70">
                        ({{ number_format($stats[$filterKey === 'downvoted' ? 'downvoted' : $filterKey]) }})
                    </span>
                </a>
            @endforeach

            <form method="GET" action="{{ route('admin.sightseeings.index') }}" class="ml-auto flex items-center gap-2">
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="text" name="ref" value="{{ $currentReference }}"
                       placeholder="MMS 1930, MMA 812 o MMN 4821" aria-label="Buscar por referencia"
                       class="dui-input dui-input-bordered dui-input-xs w-56">
                <button type="submit" class="dui-btn dui-btn-xs dui-btn-primary">Buscar</button>
                @if ($currentReference !== '')
                    <a href="{{ route('admin.sightseeings.index', ['type' => $type]) }}" class="dui-btn dui-btn-xs dui-btn-ghost">Limpiar</a>
                @endif
            </form>
        </div>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">
                {{ number_format($items->total(), 0, ',', '.') }} {{ $type === 'comparisons' ? 'comparaciones' : 'avistajes' }}
            </p>
            @if ($items->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $items->currentPage() }} de {{ $items->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th class="hidden lg:table-cell">Referencia</th>
                        <th>Perdido</th>
                        <th>{{ $type === 'comparisons' ? 'Encontrado' : 'Avistado' }}</th>
                        <x-dashboard.table-sort column="match" :sort="$sortBy" :dir="$sortDir">Match</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="score" :sort="$sortBy" :dir="$sortDir" class="hidden sm:table-cell">Score</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="distance" :sort="$sortBy" :dir="$sortDir" class="hidden md:table-cell">Distancia</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="votes_balance" :sort="$sortBy" :dir="$sortDir" class="hidden lg:table-cell">Votos</x-dashboard.table-sort>
                        <th class="hidden xl:table-cell">Versión</th>
                        <x-dashboard.table-sort column="updated_at" :sort="$sortBy" :dir="$sortDir" class="hidden md:table-cell">Actualizado</x-dashboard.table-sort>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="hover">
                            <td class="hidden font-mono text-xs text-base-content/50 lg:table-cell">{{ $row['item']->reference() }}</td>

                            <td>
                                @if ($row['lost'])
                                    <div class="flex items-center gap-2">
                                        @if ($row['lost']['thumbnail'])
                                            <img src="{{ $row['lost']['thumbnail'] }}" alt="" loading="lazy"
                                                 class="h-10 w-10 rounded-md object-cover">
                                        @else
                                            <span class="flex h-10 w-10 items-center justify-center rounded-md bg-base-200 text-xs text-base-content/40">?</span>
                                        @endif

                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium">{{ $row['lost']['name'] }}</p>
                                            <p class="text-xs text-base-content/50">
                                                {{ $row['lost']['reference'] }}
                                                <x-ui.post-status-badge :status="$row['lost']['status']" class="dui-badge-xs" />
                                            </p>
                                            @if ($row['lost']['date'])
                                                <p class="text-xs text-base-content/40">{{ $row['lost']['dateLabel'] }} {{ $row['lost']['date'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-error">Registro eliminado</span>
                                @endif
                            </td>

                            <td>
                                @if ($row['other'])
                                    <div class="flex items-center gap-2">
                                        @if ($row['other']['thumbnail'])
                                            <img src="{{ $row['other']['thumbnail'] }}" alt="" loading="lazy"
                                                 class="h-10 w-10 rounded-md object-cover">
                                        @else
                                            <span class="flex h-10 w-10 items-center justify-center rounded-md bg-base-200 text-xs text-base-content/40">?</span>
                                        @endif

                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium">{{ $row['other']['name'] }}</p>
                                            <p class="text-xs text-base-content/50">
                                                {{ $row['other']['reference'] }}
                                                <x-ui.post-status-badge :status="$row['other']['status']" class="dui-badge-xs" />
                                            </p>
                                            @if ($row['other']['date'])
                                                <p class="text-xs text-base-content/40">{{ $row['other']['dateLabel'] }} {{ $row['other']['date'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-error">Registro eliminado</span>
                                @endif
                            </td>

                            <td>
                                <span @class([
                                    'dui-badge dui-badge-sm font-bold',
                                    'dui-badge-success' => $row['matchTone'] === 'success',
                                    'dui-badge-warning' => $row['matchTone'] === 'warning',
                                    'dui-badge-error' => $row['matchTone'] === 'error',
                                ])>{{ $row['item']->match }}%</span>
                            </td>

                            <td class="hidden font-mono text-xs sm:table-cell">{{ $row['item']->score }}/{{ $engine['maxScore'] }}</td>

                            <td class="hidden text-xs md:table-cell">
                                {{ $row['item']->distance !== null ? $row['item']->distance.' km' : '—' }}
                            </td>

                            <td class="hidden text-xs lg:table-cell">
                                <span @class([
                                    'font-medium',
                                    'text-success' => $row['item']->votes_balance > 0,
                                    'text-error' => $row['item']->votes_balance < 0,
                                    'text-base-content/50' => $row['item']->votes_balance === 0,
                                ])>{{ $row['item']->votes_balance > 0 ? '+' : '' }}{{ $row['item']->votes_balance }}</span>
                            </td>

                            <td class="hidden text-xs text-base-content/50 xl:table-cell">v{{ $row['item']->version }}</td>

                            <td class="hidden text-xs md:table-cell">
                                <p>{{ $row['item']->updated_at->format('d/m/Y') }}</p>
                                <p class="text-base-content/50">{{ $row['item']->updated_at->format('H:i') }}</p>
                            </td>

                            <td>
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('admin.sightseeings.show', ['id' => $row['item']->id, 'type' => $type]) }}"
                                       class="dui-btn dui-btn-ghost dui-btn-xs">Detalle</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <x-dashboard.empty
                                    icon="sparkles"
                                    title="Sin resultados"
                                    description="El motor no registró pares con este filtro." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($items->hasPages())
        <div>
            {{ $items->links() }}
        </div>
    @endif

    <x-dashboard.panel title="Configuración del motor" subtitle="Valores vigentes al momento de cargar esta página">
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-base-content/50">Umbral de coincidencia</dt>
                <dd class="font-medium">{{ $engine['threshold'] }}%</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Score máximo</dt>
                <dd class="font-medium">{{ $engine['maxScore'] }}</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Versión del algoritmo</dt>
                <dd class="font-medium">v{{ $engine['version'] }}</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Cola de procesamiento</dt>
                <dd class="font-mono font-medium">{{ $engine['queue'] }}</dd>
            </div>
        </dl>
    </x-dashboard.panel>
@endsection
