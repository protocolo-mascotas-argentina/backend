@extends('layouts.dashboard')

@section('title', 'Nueva etiqueta - Misión Mascota')

@section('heading', 'Nueva etiqueta')
@section('subheading', 'El slug se genera solo a partir del nombre')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.tags.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver a etiquetas</a>
    </div>

    <x-dashboard.panel title="Datos de la etiqueta">
        <form action="{{ route('admin.tags.store') }}" method="POST" class="flex flex-col gap-6">
            @csrf

            <x-dashboard.input
                name="name"
                label="Nombre de la etiqueta"
                required
                class="max-w-md"
                placeholder="Ej: cachorro" />

            <x-dashboard.select
                name="type"
                label="Faceta"
                required
                class="max-w-md"
                hint="Define cuánto pesa la etiqueta cuando el comparador la encuentra en las dos fichas"
                :selected="$selectedFacet"
                :options="$facets" />

            <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
                <a href="{{ route('admin.tags.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Crear etiqueta</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
