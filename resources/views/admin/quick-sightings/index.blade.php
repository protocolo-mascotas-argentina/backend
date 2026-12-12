@extends('layouts.dashboard')

@section('title', 'Avistamientos rápidos - Misión Mascota')

@section('heading', 'Avistamientos rápidos')
@section('subheading', 'Reportes de mascotas vistas en la calle, tal como llegan desde el formulario express')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Avistamientos"
            :value="number_format($stats['total'], 0, ',', '.')"
            hint="Total reportados"
            icon="eye"
            tone="primary" />

        <x-dashboard.stat
            label="Nuevos"
            :value="number_format($stats['recent'], 0, ',', '.')"
            hint="Últimos 7 días"
            icon="sparkles"
            tone="info" />

        <x-dashboard.stat
            label="Vinculados"
            :value="number_format($stats['linked'], 0, ',', '.')"
            hint="Ya apuntan a una publicación"
            icon="link"
            tone="success" />

        <x-dashboard.stat
            label="Eliminados"
            :value="number_format($stats['deleted'], 0, ',', '.')"
            hint="Descartados por moderación"
            icon="warning"
            tone="secondary" />
    </div>

    <x-quick-sighting.funnel :funnel="$funnel" />

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.quick-sightings.index') }}" class="flex flex-col gap-4 p-4 sm:p-5">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $direction }}">

            <div class="flex flex-col gap-2 sm:flex-row">
                <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                    <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                    <input type="search"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Código, descripción, zona, usuario o email"
                           class="grow border-0 bg-transparent focus:outline-none">
                </label>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="species" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        <option value="">Todas las especies</option>
                        @foreach ($availableSpecies as $speciesKey => $speciesLabel)
                            <option value="{{ $speciesKey }}" @selected($currentSpecies === $speciesKey)>{{ $speciesLabel }}</option>
                        @endforeach
                    </select>

                    <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                        @endforeach
                    </select>

                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                    @if ($search || $currentSpecies || $currentStatus)
                        <a href="{{ route('admin.quick-sightings.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.quick-sightings.index', array_filter(['search' => $search, 'species' => $currentSpecies])) }}"
                   @class([
                       'dui-btn dui-btn-xs',
                       'dui-btn-primary' => ! $currentStatus,
                       'dui-btn-ghost' => (bool) $currentStatus,
                   ])>Todos</a>

                @foreach ($availableStatuses as $statusKey => $statusLabel)
                    <a href="{{ route('admin.quick-sightings.index', array_filter(['status' => $statusKey, 'search' => $search, 'species' => $currentSpecies])) }}"
                       @class([
                           'dui-btn dui-btn-xs',
                           'dui-btn-primary' => $currentStatus === $statusKey,
                           'dui-btn-ghost' => $currentStatus !== $statusKey,
                       ])>{{ $statusLabel }}</a>
                @endforeach
            </div>
        </form>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">
                {{ number_format($quickSightings->total(), 0, ',', '.') }} avistamientos
                @if ($search)
                    para “{{ $search }}”
                @endif
            </p>
            @if ($quickSightings->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $quickSightings->currentPage() }} de {{ $quickSightings->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <x-dashboard.table-sort column="fecha" :sort="$sort" :dir="$direction">Reportado</x-dashboard.table-sort>
                        <th>Visto</th>
                        <th class="hidden sm:table-cell">Usuario</th>
                        <th class="hidden md:table-cell">Especie</th>
                        <th class="hidden md:table-cell">Ubicación</th>
                        <th class="hidden xl:table-cell">Carga</th>
                        <th>Vínculo</th>
                        <th class="hidden lg:table-cell">Visibilidad</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr @class(['hover', 'opacity-60' => $row['sighting']->trashed()])>
                            <td>
                                <p class="whitespace-nowrap text-xs">{{ $row['sighting']->created_at->format('d/m/Y H:i') }}</p>
                                <code class="rounded bg-base-200 px-1.5 py-0.5 text-[0.65rem] text-base-content/60">{{ $row['code'] }}</code>
                                @if ($row['sighting']->trashed())
                                    <span class="dui-badge dui-badge-error dui-badge-sm">Eliminado</span>
                                @endif
                            </td>

                            <td>
                                @if ($row['seenAt'])
                                    <p class="whitespace-nowrap text-xs">{{ $row['seenAt']['formatted'] }}</p>
                                    <span @class([
                                        'dui-badge dui-badge-xs',
                                        'dui-badge-success' => $row['seenAt']['tone'] === 'success',
                                        'dui-badge-warning' => $row['seenAt']['tone'] === 'warning',
                                        'dui-badge-error' => $row['seenAt']['tone'] === 'error',
                                    ])>{{ $row['seenAt']['label'] }}</span>
                                @else
                                    <span class="text-xs text-base-content/40">Al reportar</span>
                                @endif
                            </td>

                            <td class="hidden text-xs sm:table-cell">
                                @if ($row['sighting']->user)
                                    <p class="truncate font-medium">{{ $row['sighting']->user->name }}</p>
                                @else
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">Invitado</span>
                                @endif
                                @if ($row['hasContact'])
                                    <p class="text-base-content/50">📱 Con contacto</p>
                                @endif
                            </td>

                            <td class="hidden whitespace-nowrap text-xs md:table-cell">
                                {{ $row['species'] ?? '—' }}
                            </td>

                            <td class="hidden md:table-cell">
                                <span @class([
                                    'dui-badge dui-badge-sm whitespace-nowrap',
                                    'dui-badge-success' => $row['location']['tone'] === 'success',
                                    'dui-badge-info' => $row['location']['tone'] === 'info',
                                    'dui-badge-ghost' => $row['location']['tone'] === 'ghost',
                                ])>{{ $row['location']['label'] }}</span>
                            </td>

                            <td class="hidden xl:table-cell">
                                @if ($row['completion'])
                                    <p class="font-mono text-xs">{{ $row['completion']['formatted'] }}</p>
                                    <p class="text-xs text-base-content/50">{{ $row['completion']['label'] }}</p>
                                @else
                                    <span class="text-xs text-base-content/40">—</span>
                                @endif
                            </td>

                            <td>
                                @if ($row['sighting']->quickSightseeing?->isLinked())
                                    <span class="dui-badge dui-badge-primary dui-badge-sm">🔗 Vinculado</span>
                                    @if ($row['sighting']->quickSightseeing->linkedPost)
                                        <p class="truncate text-xs text-base-content/50">{{ $row['sighting']->quickSightseeing->linkedPost->pet_name }}</p>
                                    @endif
                                @elseif ($row['sighting']->quickSightseeing)
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">Sin vincular</span>
                                @else
                                    <span class="dui-tooltip dui-badge dui-badge-warning dui-badge-sm" data-tip="Todavía no se generó el registro">Sin registro</span>
                                @endif
                            </td>

                            <td class="hidden lg:table-cell">
                                <x-ui.sightseeing-visibility-badge :visibility="$row['sighting']->quickSightseeing?->visibility" />
                            </td>

                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.quick-sightings.show', $row['sighting']) }}"
                                       class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                       data-tip="Ver detalles">
                                        <x-dashboard.icon name="eye" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-dashboard.empty
                                    icon="eye"
                                    title="Sin avistamientos"
                                    description="Ningún avistamiento rápido coincide con la búsqueda o el filtro aplicado." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($quickSightings->hasPages())
        <div>
            {{ $quickSightings->links() }}
        </div>
    @endif
@endsection
