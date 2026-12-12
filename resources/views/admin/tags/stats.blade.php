@extends('layouts.dashboard')

@section('title', 'Uso de etiquetas - Misión Mascota')

@section('heading', 'Uso de etiquetas')
@section('subheading', 'Cuántas fichas de mascota lleva asignada cada etiqueta')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.tags.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver a etiquetas</a>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Etiquetas"
            :value="number_format($stats['total'])"
            hint="Creadas en total"
            icon="grid"
            tone="primary" />

        <x-dashboard.stat
            label="En uso"
            :value="number_format($stats['used'])"
            hint="Asignadas al menos una vez"
            icon="check"
            tone="success" />

        <x-dashboard.stat
            label="Sin usar"
            :value="number_format($stats['unused'])"
            hint="Candidatas a limpiar"
            icon="warning"
            :tone="$stats['unused'] > 0 ? 'warning' : 'success'" />

        <x-dashboard.stat
            label="Asignaciones"
            :value="number_format($stats['taggings'])"
            hint="Etiquetas puestas sobre fichas"
            icon="paw"
            tone="info" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Etiqueta</th>
                        <th>Faceta</th>
                        <th class="text-right">Veces usada</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tags as $tag)
                        <tr class="hover">
                            <td class="font-medium">{{ $tag->name }}</td>
                            <td><span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $facets[$tag->id] }}</span></td>
                            <td class="text-right">
                                @if ($tag->usage_count > 0)
                                    <span class="dui-badge dui-badge-info dui-badge-sm">{{ number_format($tag->usage_count) }}</span>
                                @else
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">0</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                <x-dashboard.empty
                                    icon="grid"
                                    title="Sin etiquetas"
                                    description="Todavía no se creó ninguna etiqueta." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
