@extends('layouts.dashboard')

@section('title', 'Uploads huérfanos - Misión Mascota')

@section('heading', 'Uploads huérfanos')
@section('subheading', 'Directorios en storage/uploads/ que quedaron sin ningún FormSubmission asociado')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-dashboard.stat
            label="Directorios"
            :value="number_format($totals['count'])"
            hint="Huérfanos con este filtro"
            icon="warning"
            :tone="$totals['count'] > 0 ? 'error' : 'success'" />

        <x-dashboard.stat
            label="Archivos"
            :value="number_format($totals['files'])"
            hint="Dentro de esos directorios"
            icon="grid"
            tone="warning" />

        <x-dashboard.stat
            label="Espacio"
            :value="$totals['size']"
            hint="Se libera al eliminarlos"
            icon="chart"
            tone="info" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.orphaned-uploads.index') }}" class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:p-5">
            <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                <input type="search" name="search" value="{{ $search }}" placeholder="Buscar por event_id"
                       class="grow border-0 bg-transparent focus:outline-none">
            </label>

            <label class="flex items-center gap-2 text-sm">
                <span class="whitespace-nowrap">Más antiguos que</span>
                <input type="number" name="min_age_hours" min="0" max="8760" value="{{ $minAgeHours }}"
                       class="dui-input dui-input-bordered dui-input-sm w-24">
                <span>horas</span>
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                @if ($search !== '' || $minAgeHours !== 24)
                    <a href="{{ route('admin.orphaned-uploads.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    @if ($totals['count'] > 0)
        <form method="POST" action="{{ route('admin.orphaned-uploads.bulk-destroy') }}"
              data-confirm="¿Eliminar TODOS los {{ $totals['count'] }} directorios huérfanos que cumplen el filtro? Esta acción no se puede deshacer."
              class="dui-alert dui-alert-error flex flex-wrap items-center justify-between gap-3">
            @csrf
            @method('DELETE')
            <input type="hidden" name="min_age_hours" value="{{ $minAgeHours }}">
            <input type="hidden" name="search" value="{{ $search }}">

            <span class="text-sm">
                Eliminar <strong>{{ $totals['count'] }}</strong> directorios más antiguos que <strong>{{ $minAgeHours }}h</strong>@if ($search !== '') que coincidan con <strong>“{{ $search }}”</strong>@endif.
            </span>

            <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar todos</button>
        </form>
    @endif

    <form method="POST" action="{{ route('admin.orphaned-uploads.bulk-destroy') }}"
          x-data="orphanSelection"
          @submit="confirmSelection($event)">
        @csrf
        @method('DELETE')
        <input type="hidden" name="min_age_hours" value="{{ $minAgeHours }}">
        <input type="hidden" name="search" value="{{ $search }}">

        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th class="w-8">
                                <input type="checkbox" @change="toggleAll($event.target.checked)" class="dui-checkbox dui-checkbox-sm">
                            </th>
                            <th>Event ID</th>
                            <th>Archivos</th>
                            <th class="hidden sm:table-cell">Tamaño</th>
                            <th class="hidden md:table-cell">Última modificación</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orphans as $orphan)
                            <tr class="hover">
                                <td>
                                    <input type="checkbox" name="event_ids[]" value="{{ $orphan['event_id'] }}"
                                           x-model="selected" class="dui-checkbox dui-checkbox-sm">
                                </td>

                                <td>
                                    <p class="font-mono text-xs">{{ $orphan['event_id'] }}</p>
                                    @if ($orphan['created_at'])
                                        <p class="text-xs text-base-content/50">creado {{ $orphan['created_at']->diffForHumans() }}</p>
                                    @endif
                                </td>

                                <td>
                                    @if ($orphan['previews'] !== [])
                                        <div x-data="orphanPreview" class="inline-block">
                                            <span class="inline-flex cursor-help items-center gap-2"
                                                  @mouseenter="show($event)" @mousemove="move($event)" @mouseleave="hide()">
                                                <img src="{{ $orphan['previews'][0] }}" alt="" loading="lazy"
                                                     class="h-10 w-10 rounded border border-base-300 object-cover">
                                                <span>{{ $orphan['file_count'] }}</span>
                                            </span>

                                            <template x-teleport="body">
                                                <div x-show="open" x-cloak
                                                     :style="`position: fixed; left: ${x}px; top: ${y}px; z-index: 9999;`"
                                                     class="pointer-events-none rounded-lg border border-base-300 bg-base-100 p-2 shadow-xl">
                                                    <div class="grid w-64 grid-cols-4 gap-1">
                                                        @foreach ($orphan['previews'] as $preview)
                                                            <img src="{{ $preview }}" alt="" loading="lazy"
                                                                 class="aspect-square w-full rounded border border-base-300 object-cover">
                                                        @endforeach
                                                    </div>
                                                    @if ($orphan['hidden_previews'] > 0)
                                                        <p class="mt-1 text-xs text-base-content/50">+{{ $orphan['hidden_previews'] }} más</p>
                                                    @endif
                                                </div>
                                            </template>
                                        </div>
                                    @else
                                        {{ $orphan['file_count'] }}
                                    @endif
                                </td>

                                <td class="hidden text-xs sm:table-cell">{{ $orphan['size_human'] }}</td>

                                <td class="hidden text-xs md:table-cell">
                                    <p>{{ $orphan['last_modified']->format('Y-m-d H:i') }}</p>
                                    <p class="text-base-content/50">{{ $orphan['last_modified']->diffForHumans() }}</p>
                                </td>

                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.orphaned-uploads.show', $orphan['event_id']) }}"
                                           class="dui-btn dui-btn-ghost dui-btn-xs">Ver</a>

                                        <button type="submit" form="delete-one-{{ $orphan['event_id'] }}"
                                                data-confirm="¿Eliminar {{ $orphan['event_id'] }}?"
                                                class="dui-btn dui-btn-ghost dui-btn-xs text-error">Eliminar</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-dashboard.empty
                                        icon="check"
                                        title="Nada huérfano"
                                        description="No se encontraron uploads huérfanos con los filtros actuales." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-base-300 px-4 py-3 sm:px-5">
                <button type="submit" x-bind:disabled="selected.length === 0" class="dui-btn dui-btn-error dui-btn-sm">
                    Eliminar seleccionados (<span x-text="selected.length"></span>)
                </button>

                <div>{{ $orphans->links() }}</div>
            </div>
        </div>
    </form>

    @foreach ($orphans as $orphan)
        <form id="delete-one-{{ $orphan['event_id'] }}" method="POST"
              action="{{ route('admin.orphaned-uploads.destroy', $orphan['event_id']) }}">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection

@push('scripts')
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            Alpine.data('orphanSelection', () => ({
                selected: [],

                toggleAll(checked) {
                    const boxes = this.$root.querySelectorAll('input[name="event_ids[]"]');

                    boxes.forEach((box) => box.checked = checked);
                    this.selected = checked ? Array.from(boxes).map((box) => box.value) : [];
                },

                confirmSelection(event) {
                    if (this.selected.length === 0) {
                        alert('Seleccioná al menos un directorio.');
                        event.preventDefault();

                        return;
                    }

                    if (!confirm(`¿Eliminar ${this.selected.length} directorios seleccionados?`)) {
                        event.preventDefault();
                    }
                },
            }));

            Alpine.data('orphanPreview', () => ({
                open: false,
                x: 0,
                y: 0,

                show(event) {
                    this.open = true;
                    this.move(event);
                },

                move(event) {
                    this.x = event.clientX + 12;
                    this.y = event.clientY + 12;
                },

                hide() {
                    this.open = false;
                },
            }));
        });
    </script>
@endpush
