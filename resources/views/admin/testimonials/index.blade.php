@extends('layouts.dashboard')

@section('title', 'Testimonios - Misión Mascota')

@section('heading', 'Testimonios')
@section('subheading', 'Lo que cuentan las familias que se reencontraron con su mascota')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Testimonios"
            :value="number_format($stats['total'], 0, ',', '.')"
            hint="Recibidos en total"
            icon="heart"
            tone="primary" />

        <x-dashboard.stat
            label="Pendientes"
            :value="number_format($stats['pending'], 0, ',', '.')"
            hint="Esperando moderación"
            icon="clock"
            :tone="$stats['pending'] > 0 ? 'warning' : 'success'" />

        <x-dashboard.stat
            label="Aprobados"
            :value="number_format($stats['approved'], 0, ',', '.')"
            hint="Visibles en el sitio"
            icon="check"
            tone="success" />

        <x-dashboard.stat
            label="Con consentimiento"
            :value="number_format($stats['with_consent'], 0, ',', '.')"
            hint="Autorizan publicar su nombre"
            icon="user"
            tone="info" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.testimonials.index') }}" class="flex flex-col gap-2 p-4 sm:flex-row sm:p-5">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $direction }}">

            <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                <input type="search" name="search" value="{{ $search ?? '' }}"
                       placeholder="Persona, mascota, caso o mensaje"
                       class="grow border-0 bg-transparent focus:outline-none">
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <select name="status" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    <option value="">Todos los estados</option>
                    @foreach ($availableStatuses as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($currentStatus === $statusKey)>{{ $statusLabel }}</option>
                    @endforeach
                </select>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="consent" value="1" @checked($onlyWithConsent) class="dui-checkbox dui-checkbox-sm">
                    <span>Solo con consentimiento</span>
                </label>

                <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                    @endforeach
                </select>

                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                @if ($search || $currentStatus || $onlyWithConsent)
                    <a href="{{ route('admin.testimonials.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">
                {{ number_format($testimonials->total(), 0, ',', '.') }} testimonios
                @if ($search)
                    para “{{ $search }}”
                @endif
            </p>
            @if ($testimonials->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $testimonials->currentPage() }} de {{ $testimonials->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <x-dashboard.table-sort column="id" :sort="$sort" :dir="$direction" class="hidden lg:table-cell">ID</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="persona" :sort="$sort" :dir="$direction">Persona</x-dashboard.table-sort>
                        <th class="hidden sm:table-cell">Mascota</th>
                        <th class="hidden xl:table-cell">Caso</th>
                        <x-dashboard.table-sort column="rating" :sort="$sort" :dir="$direction">Rating</x-dashboard.table-sort>
                        <th>Estado</th>
                        <x-dashboard.table-sort column="prioridad" :sort="$sort" :dir="$direction" class="hidden md:table-cell">Prioridad</x-dashboard.table-sort>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($testimonials as $testimonial)
                        <tr class="hover">
                            <td class="hidden text-xs text-base-content/50 lg:table-cell">{{ $testimonial->id }}</td>

                            <td>
                                <p class="font-medium">
                                    <a href="{{ route('admin.testimonials.show', $testimonial) }}" class="hover:text-primary hover:underline">{{ $testimonial->person_name }}</a>
                                </p>
                                <p class="max-w-xs truncate text-xs text-base-content/50">{{ \Illuminate\Support\Str::limit($testimonial->public_message, 80) }}</p>
                                @if ($testimonial->consent)
                                    <span class="dui-badge dui-badge-success dui-badge-sm">Consentimiento</span>
                                @else
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">Sin consentimiento</span>
                                @endif
                            </td>

                            <td class="hidden text-sm sm:table-cell">{{ $testimonial->pet_name }}</td>

                            <td class="hidden font-mono text-xs xl:table-cell">{{ $testimonial->case_number }}</td>

                            <td><x-ui.rating-stars :rating="$testimonial->rating" /></td>

                            <td>
                                @if ($testimonial->approved)
                                    <span class="dui-badge dui-badge-success dui-badge-sm">Aprobado</span>
                                @else
                                    <span class="dui-badge dui-badge-warning dui-badge-sm">Pendiente</span>
                                @endif
                            </td>

                            <td class="hidden font-mono text-xs md:table-cell">{{ $testimonial->priority }}</td>

                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.testimonials.show', $testimonial) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Ver</a>

                                    <a href="{{ route('admin.testimonials.edit', $testimonial) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Editar</a>

                                    @can('approve testimonial')
                                        @if ($testimonial->approved)
                                            <form method="POST" action="{{ route('admin.testimonials.reject', $testimonial) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-warning">Rechazar</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.testimonials.approve', $testimonial) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-success">Aprobar</button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-dashboard.empty
                                    icon="heart"
                                    title="Sin testimonios"
                                    description="Ningún testimonio coincide con la búsqueda o el filtro aplicado." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($testimonials->hasPages())
        <div>
            {{ $testimonials->links() }}
        </div>
    @endif
@endsection
