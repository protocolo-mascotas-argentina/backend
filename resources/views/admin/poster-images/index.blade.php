@extends('layouts.dashboard')

@section('title', 'Carteles generados - Misión Mascota')

@section('heading', 'Carteles generados')
@section('subheading', 'Publicaciones creadas desde el generador de carteles para redes sociales')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-dashboard.stat
            label="Carteles"
            :value="number_format($stats['total'], 0, ',', '.')"
            hint="Total generados"
            icon="poster"
            tone="primary" />

        <x-dashboard.stat
            label="Nuevos"
            :value="number_format($stats['recent'], 0, ',', '.')"
            hint="Últimos 7 días"
            icon="sparkles"
            tone="info" />

        <x-dashboard.stat
            label="Sin cuenta"
            :value="number_format($stats['guests'], 0, ',', '.')"
            hint="Generados por invitados"
            icon="user"
            tone="secondary" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.poster-images.index') }}" class="flex flex-col gap-2 p-4 sm:flex-row sm:p-5">
            <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                <input type="search"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="ID, lote, caso, nombre, zona o teléfono"
                       class="grow border-0 bg-transparent focus:outline-none">
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <select name="template" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    <option value="">Todos los tipos</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->value }}" @selected($currentTemplate === $template)>{{ $template->label() }}</option>
                    @endforeach
                </select>

                <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                    @endforeach
                </select>

                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                @if ($search || $currentTemplate)
                    <a href="{{ route('admin.poster-images.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">
                {{ number_format($posters->total(), 0, ',', '.') }} carteles
                @if ($search)
                    para “{{ $search }}”
                @endif
            </p>
            @if ($posters->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $posters->currentPage() }} de {{ $posters->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>#</th>
                        <th class="hidden xl:table-cell">Lote</th>
                        <th class="hidden xl:table-cell">Caso</th>
                        <th>Tipo</th>
                        <th>Nombre</th>
                        <th class="hidden md:table-cell">Zona</th>
                        <th class="hidden lg:table-cell">Usuario</th>
                        <th class="hidden sm:table-cell">Fecha</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posters as $poster)
                        <tr class="hover">
                            <td class="font-mono text-xs">#{{ $poster->id }}</td>

                            <td class="hidden font-mono text-xs text-base-content/60 xl:table-cell">
                                {{ $poster->submission_uuid ? substr($poster->submission_uuid, 0, 8) : '—' }}
                            </td>

                            <td class="hidden font-mono text-xs text-base-content/60 xl:table-cell">
                                {{ $poster->case_key ? substr($poster->case_key, 0, 24) : '—' }}
                            </td>

                            <td><span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $poster->template->label() }}</span></td>

                            <td class="font-medium">{{ $poster->payload['name'] ?? '—' }}</td>

                            <td class="hidden text-xs md:table-cell">{{ $poster->payload['zone'] ?? '—' }}</td>

                            <td class="hidden text-xs lg:table-cell">{{ $poster->user?->email ?? 'Invitado' }}</td>

                            <td class="hidden text-xs text-base-content/50 sm:table-cell">{{ $poster->created_at->format('d/m/Y H:i') }}</td>

                            <td>
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('admin.poster-images.show', $poster) }}"
                                       class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                       data-tip="Ver cartel">
                                        <x-dashboard.icon name="eye" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-dashboard.empty
                                    icon="poster"
                                    title="Sin carteles"
                                    description="No hay carteles generados para los filtros seleccionados." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($posters->hasPages())
        <div>
            {{ $posters->links() }}
        </div>
    @endif
@endsection
