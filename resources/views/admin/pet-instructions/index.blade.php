@extends('layouts.dashboard')

@section('title', 'Instructivos previos a publicar - Misión Mascota')

@section('heading', 'Instructivos previos a publicar')
@section('subheading', 'Lo que la familia lee y acepta antes de que se abra el formulario')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-dashboard.stat
            label="Instructivos"
            :value="number_format($stats['total'])"
            hint="Combinaciones cargadas"
            icon="book"
            tone="primary" />

        <x-dashboard.stat
            label="Activos"
            :value="number_format($stats['enabled'])"
            hint="Se muestran en el formulario"
            icon="eye"
            tone="success" />

        <x-dashboard.stat
            label="Aceptaciones"
            :value="number_format($stats['acceptances'])"
            hint="Registradas en total"
            icon="check"
            tone="secondary" />
    </div>

    <div>
        <a href="{{ route('admin.pet-instructions.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nuevo instructivo</a>
    </div>

    @if ($sets->isEmpty())
        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <x-dashboard.empty
                icon="book"
                title="No hay instructivos cargados"
                description="Sin instructivo, el formulario abre directo en el primer paso.">
                <a href="{{ route('admin.pet-instructions.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">Nuevo instructivo</a>
            </x-dashboard.empty>
        </div>
    @else
        <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <ul class="divide-y divide-base-300">
                @foreach ($sets as $set)
                    <li class="flex flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-medium">{{ $set->label() }}</h3>
                                @if ($set->enabled)
                                    <span class="dui-badge dui-badge-success dui-badge-sm">Activo</span>
                                @else
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">Inactivo</span>
                                @endif
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">Revisión {{ $set->revision }}</span>
                            </div>

                            <p class="mt-1 truncate text-sm text-base-content/60">{{ $set->headline }}</p>

                            <p class="mt-1 text-xs text-base-content/60">
                                {{ $set->items_count }} {{ $set->items_count === 1 ? 'indicación' : 'indicaciones' }}
                                · {{ $set->acceptances_count }} {{ $set->acceptances_count === 1 ? 'aceptación' : 'aceptaciones' }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ route('admin.pet-instructions.edit', $set) }}" class="dui-btn dui-btn-ghost dui-btn-sm">Editar</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
