@extends('layouts.dashboard')

@section('title', 'Etiquetas - Misión Mascota')

@section('heading', 'Etiquetas')
@section('subheading', 'Las etiquetas que se pueden asignar a las fichas de mascotas')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-base-content/60">{{ number_format($count) }} etiquetas</p>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.tags.stats') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Uso de etiquetas</a>
            <a href="{{ route('admin.tags.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nueva etiqueta</a>
        </div>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Faceta</th>
                        <th class="hidden sm:table-cell">Slug</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tags as $tag)
                        <tr class="hover">
                            <td class="font-medium">{{ $tag->name }}</td>
                            <td><span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $facets[$tag->id] }}</span></td>
                            <td class="hidden font-mono text-xs text-base-content/60 sm:table-cell">{{ $tag->slug }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.tags.edit', $tag->id) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Editar</a>

                                    <form action="{{ route('admin.tags.destroy', $tag->id) }}" method="POST"
                                          data-confirm="¿Seguro que querés eliminar esta etiqueta?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-dashboard.empty
                                    icon="grid"
                                    title="Sin etiquetas"
                                    description="Todavía no se creó ninguna etiqueta.">
                                    <a href="{{ route('admin.tags.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nueva etiqueta</a>
                                </x-dashboard.empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
