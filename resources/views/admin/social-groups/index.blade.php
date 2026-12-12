@extends('layouts.dashboard')

@section('title', 'Directorio de grupos')
@section('heading', 'Directorio de grupos')
@section('subheading', 'Grupos de Facebook y otras comunidades que recomendamos en las fichas de su zona')

@section('content')
    <div class="flex flex-col gap-6">

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.social-groups.candidates.index') }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                Cola de revisión
                @if ($pendingCount > 0)
                    <span class="dui-badge dui-badge-warning dui-badge-sm">{{ $pendingCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.social-groups.map') }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                Mapa de cobertura
            </a>
            <a href="{{ route('admin.social-groups.create') }}" class="dui-btn dui-btn-secondary dui-btn-sm">
                Nuevo grupo
            </a>
        </div>

        @include('admin.social-groups._flash')

        <form method="GET" action="{{ route('admin.social-groups.index') }}"
            class="dui-card grid grid-cols-1 gap-3 border border-base-300 bg-base-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nombre, zona o url"
                class="dui-input dui-input-bordered dui-input-sm w-full lg:col-span-2">

            <select name="platform" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                <option value="">Toda plataforma</option>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->value }}" @selected(($filters['platform'] ?? '') === $platform->value)>
                        {{ $platform->label() }}
                    </option>
                @endforeach
            </select>

            <select name="species" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                <option value="">Toda especie</option>
                @foreach ($speciesOptions as $species)
                    <option value="{{ $species->value }}" @selected(($filters['species'] ?? '') === $species->value)>
                        {{ $species === \App\Utils\Enums\Species::DOG ? 'Perros' : ($species === \App\Utils\Enums\Species::CAT ? 'Gatos' : 'Ambas') }}
                    </option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <select name="status" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                    <option value="">Todo estado</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">Filtrar</button>
            </div>
        </form>

        <div class="dui-card border border-base-300 bg-base-100">
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-zebra">
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th>Especie</th>
                            <th>Cobertura</th>
                            <th>Calificación</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($groups as $group)
                            <tr>
                                <td>
                                    <div class="flex flex-col gap-1">
                                        <span class="font-medium text-base-content">{{ $group->name }}</span>
                                        <a href="{{ $group->url }}" target="_blank" rel="noopener noreferrer"
                                            class="max-w-xs truncate text-xs text-info hover:underline">{{ $group->url }}</a>
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm w-fit">{{ $group->platform->label() }}</span>
                                    </div>
                                </td>
                                <td><x-social-group.species-badge :species="$group->species" /></td>
                                <td class="text-sm text-base-content/70">
                                    {{ $group->area_label ?? '—' }}
                                    @if ($group->center_lat && $group->center_lng)
                                        <span class="block text-xs">radio {{ $group->radius_km }} km</span>
                                    @else
                                        <span class="block text-xs text-warning">sin coordenadas: no se recomienda</span>
                                    @endif
                                </td>
                                <td><x-social-group.rating :rating="$group->rating" /></td>
                                <td>
                                    <span class="dui-badge dui-badge-sm {{ $group->status === \App\Utils\Enums\SocialGroupStatus::ACTIVE ? 'dui-badge-success' : 'dui-badge-ghost' }}">
                                        {{ $group->status->label() }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.social-groups.edit', $group) }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-xs">Editar</a>
                                        <form method="POST" action="{{ route('admin.social-groups.destroy', $group) }}"
                                            data-confirm="¿Eliminar este grupo del directorio?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dui-btn dui-btn-error dui-btn-outline dui-btn-xs">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-base-content/60">
                                    No hay grupos cargados todavía.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $groups->links() }}
        </div>
    </div>
@endsection
