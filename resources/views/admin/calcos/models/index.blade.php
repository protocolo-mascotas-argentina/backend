@extends('layouts.dashboard')

@section('title', 'Modelos de calcos - Misión Mascota')

@section('heading', 'Archivos de calcos')
@section('subheading', 'Modelos, fichas técnicas y archivos maestros')

@section('content')
    @include('admin._flash')
    @include('admin.calcos._tabs')

    <div class="flex justify-end">
        <a href="{{ route('admin.calcos.models.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nuevo modelo</a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-base-300">
        <table class="dui-table dui-table-sm">
            <thead>
                <tr>
                    <th>Modelo</th>
                    <th>Medida</th>
                    <th>Maestro vigente</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($models as $model)
                    <tr>
                        <td>
                            <p class="font-semibold">{{ $model->name }}</p>
                            <p class="font-mono text-xs text-base-content/60">{{ $model->slug }}</p>
                        </td>
                        <td>{{ $model->specSheet()[0]['value'] }}</td>
                        <td>
                            @if($model->currentVersion)
                                {{ $model->currentVersion->label() }} · {{ $model->currentVersion->width_px }} × {{ $model->currentVersion->height_px }} px
                                ({{ $model->effectiveDpi($model->currentVersion->width_px, $model->currentVersion->height_px) }} dpi)
                                <span class="text-xs text-base-content/60">· {{ $model->versions_count }} {{ $model->versions_count === 1 ? 'versión' : 'versiones' }}</span>
                            @else
                                <span class="text-base-content/60">Sin maestro</span>
                            @endif
                        </td>
                        <td>
                            @if($model->isPublished())
                                <span class="dui-badge dui-badge-success">Publicado</span>
                            @elseif($model->printabilityIssue())
                                <span class="dui-badge dui-badge-warning" title="{{ $model->printabilityIssue() }}">No imprimible</span>
                            @else
                                <span class="dui-badge dui-badge-ghost">Borrador</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.calcos.models.edit', $model) }}" class="dui-btn dui-btn-ghost dui-btn-xs">Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-base-content/60">Todavía no hay modelos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
