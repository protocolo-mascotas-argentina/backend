@extends('layouts.dashboard')

@section('title', 'Formularios - Misión Mascota')

@section('heading', 'Formularios')
@section('subheading', 'Seguí el estado de cada envío desde que entra hasta que se publica')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Formularios"
            :value="number_format($stats['total'], 0, ',', '.')"
            hint="Total recibidos"
            icon="inbox"
            tone="primary" />

        <x-dashboard.stat
            label="Nuevos"
            :value="number_format($stats['recent'], 0, ',', '.')"
            hint="Últimos 7 días"
            icon="sparkles"
            tone="info" />

        <x-dashboard.stat
            label="Sin procesar"
            :value="number_format($stats['pending'], 0, ',', '.')"
            hint="Todavía no generaron publicación"
            icon="clock"
            :tone="$stats['pending'] > 0 ? 'warning' : 'success'" />

        <x-dashboard.stat
            label="Eliminados"
            :value="number_format($stats['deleted'], 0, ',', '.')"
            hint="Descartados por moderación"
            icon="warning"
            tone="secondary" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.submissions.index') }}" class="flex flex-col gap-4 p-4 sm:p-5">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $direction }}">

            <div class="flex flex-col gap-2 sm:flex-row">
                <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                    <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                    <input type="search"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Código, nombre de mascota, usuario o email"
                           class="grow border-0 bg-transparent focus:outline-none">
                </label>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="type" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        <option value="">Todos los tipos</option>
                        @foreach ($availableTypes as $formType)
                            <option value="{{ $formType->value }}" @selected($currentType === $formType->value)>
                                {{ $formType->label() }}
                            </option>
                        @endforeach
                    </select>

                    <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                        @endforeach
                    </select>

                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                    @if ($search || $currentType || $currentStatus)
                        <a href="{{ route('admin.submissions.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.submissions.index', array_filter(['search' => $search, 'type' => $currentType])) }}"
                   @class([
                       'dui-btn dui-btn-xs',
                       'dui-btn-primary' => ! $currentStatus,
                       'dui-btn-ghost' => (bool) $currentStatus,
                   ])>Todos</a>

                @foreach ($availableStatuses as $statusKey => $statusLabel)
                    <a href="{{ route('admin.submissions.index', array_filter(['status' => $statusKey, 'search' => $search, 'type' => $currentType])) }}"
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
                {{ number_format($formSubmissions->total(), 0, ',', '.') }} formularios
                @if ($search)
                    para “{{ $search }}”
                @endif
            </p>
            @if ($formSubmissions->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $formSubmissions->currentPage() }} de {{ $formSubmissions->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <x-dashboard.table-sort column="id" :sort="$sort" :dir="$direction" class="hidden lg:table-cell">ID</x-dashboard.table-sort>
                        <th>Mascota</th>
                        <x-dashboard.table-sort column="tipo" :sort="$sort" :dir="$direction">Tipo</x-dashboard.table-sort>
                        <th class="hidden md:table-cell">Área</th>
                        <th class="hidden sm:table-cell">Usuario</th>
                        <x-dashboard.table-sort column="fecha" :sort="$sort" :dir="$direction" class="hidden md:table-cell">Recibido</x-dashboard.table-sort>
                        <th>Estado</th>
                        <x-dashboard.table-sort column="procesos" :sort="$sort" :dir="$direction" class="hidden lg:table-cell">Procesos</x-dashboard.table-sort>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($formSubmissions as $formSubmission)
                        <tr @class(['hover', 'opacity-60' => $formSubmission->trashed()])>
                            <td class="hidden text-xs text-base-content/50 lg:table-cell">{{ $formSubmission->id }}</td>

                            <td>
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ $formSubmission->fromPayload('pet_name') ?: 'Sin nombre' }}
                                    </p>
                                    <code class="rounded bg-base-200 px-1.5 py-0.5 text-[0.65rem] text-base-content/60">
                                        {{ $formSubmission->event_id }}
                                    </code>
                                </div>
                            </td>

                            <td><x-ui.form-type-badge :type="$formSubmission->type" /></td>

                            <td class="hidden max-w-[16rem] truncate text-xs text-base-content/70 md:table-cell">
                                {{ $formSubmission->getArea() ?: '—' }}
                            </td>

                            <td class="hidden text-xs sm:table-cell">
                                @if ($formSubmission->user)
                                    <p class="truncate font-medium">{{ $formSubmission->user->name }}</p>
                                    <p class="truncate text-base-content/50">{{ $formSubmission->user->email }}</p>
                                @else
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">Invitado</span>
                                @endif
                            </td>

                            <td class="hidden md:table-cell">
                                <p class="text-xs text-base-content/70">{{ $formSubmission->created_at->diffForHumans() }}</p>
                                <p class="text-xs text-base-content/40">{{ $formSubmission->created_at->toFormattedDateString() }}</p>
                            </td>

                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @if ($formSubmission->trashed())
                                        <span class="dui-badge dui-badge-error dui-badge-sm">Eliminado</span>
                                    @endif

                                    @if ($formSubmission->isProcessed())
                                        <span class="dui-tooltip dui-badge dui-badge-success dui-badge-sm" data-tip="Generó publicación">Publicado</span>
                                    @else
                                        <span class="dui-tooltip dui-badge dui-badge-warning dui-badge-sm" data-tip="Sin publicación asociada">Pendiente</span>
                                    @endif

                                    @if ($formSubmission->isStructured())
                                        <span class="dui-tooltip dui-badge dui-badge-success dui-badge-sm dui-badge-outline" data-tip="Ficha de mascota creada">Estructura</span>
                                    @else
                                        <span class="dui-tooltip dui-badge dui-badge-ghost dui-badge-sm" data-tip="Sin ficha de mascota">Sin estructura</span>
                                    @endif
                                </div>
                            </td>

                            <td class="hidden font-mono text-xs text-base-content/60 lg:table-cell">
                                {{ $formSubmission->process_count }}
                            </td>

                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    @if ($formSubmission->isStructured())
                                        <a href="{{ route('pet.profile', $formSubmission->getPetId()) }}"
                                           target="_blank" rel="noopener"
                                           class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                           data-tip="Ver publicación">
                                            <x-dashboard.icon name="eye" class="h-4 w-4" />
                                        </a>
                                    @endif

                                    @can('system')
                                        @if (! $formSubmission->trashed())
                                            <a href="{{ route('admin.submissions.edit', $formSubmission->id) }}"
                                               class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                               data-tip="Editar y reprocesar">
                                                <x-dashboard.icon name="pencil" class="h-4 w-4" />
                                            </a>

                                            <form method="POST" action="{{ route('admin.submissions.reprocess', $formSubmission->id) }}"
                                                  data-confirm="¿Volver a procesar este formulario?">
                                                @csrf
                                                <button type="submit"
                                                        class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                                        data-tip="Reprocesar">
                                                    <x-dashboard.icon name="refresh" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endif
                                    @endcan

                                    @can('manage posts')
                                        @if (! $formSubmission->trashed() && $formSubmission->hasSpecies())
                                            <a href="{{ route('admin.submissions.species-confirm', $formSubmission->id) }}"
                                               class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                               data-tip="Corregir especie">
                                                <x-dashboard.icon name="paw" class="h-4 w-4" />
                                            </a>
                                        @endif
                                    @endcan

                                    @can('delete form submissions')
                                        @if (! $formSubmission->trashed())
                                            <a href="{{ route('admin.submissions.destroy-form', $formSubmission->id) }}"
                                               class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square text-error"
                                               data-tip="Eliminar formulario">
                                                <x-dashboard.icon name="warning" class="h-4 w-4" />
                                            </a>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-dashboard.empty
                                    icon="inbox"
                                    title="Sin formularios"
                                    description="Ningún formulario coincide con la búsqueda o el filtro aplicado." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($formSubmissions->hasPages())
        <div>
            {{ $formSubmissions->links() }}
        </div>
    @endif
@endsection
