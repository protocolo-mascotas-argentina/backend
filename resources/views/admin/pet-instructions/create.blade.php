@extends('layouts.dashboard')

@section('title', 'Nuevo instructivo - Misión Mascota')

@section('heading', 'Nuevo instructivo')
@section('subheading', 'Elegí a qué formulario se aplica; las indicaciones se cargan después')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.pet-instructions.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a instructivos
        </a>
    </div>

    <x-dashboard.panel title="Alcance y encabezado">
        <form action="{{ route('admin.pet-instructions.store') }}" method="POST" class="flex flex-col gap-6">
            @csrf

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <x-dashboard.select
                    name="post_type"
                    label="Tipo de publicación"
                    required
                    :options="$postTypes"
                    placeholder="Elegí una opción"
                    hint="Perdidos y encontrados leen indicaciones distintas." />

                <x-dashboard.select
                    name="species"
                    label="Especie"
                    required
                    :options="$speciesOptions"
                    placeholder="Elegí una opción"
                    hint="«Todas las especies» se usa sólo si no hay uno específico." />
            </div>

            <x-dashboard.input
                name="headline"
                label="Título"
                required
                placeholder="Antes de publicar"
                hint="Encabeza el primer paso del formulario." />

            <x-dashboard.input
                name="subheadline"
                label="Bajada"
                placeholder="Tres minutos de lectura que cambian el resultado de la búsqueda."
                hint="Opcional. Una línea debajo del título." />

            <x-dashboard.input
                name="acceptance_label"
                label="Texto de la casilla"
                required
                value="Leí y entiendo estas indicaciones."
                hint="Lo que la familia marca para poder continuar." />

            <x-dashboard.checkbox
                name="enabled"
                label="Activo"
                submit-false
                :checked="true"
                hint="Si está inactivo, el formulario abre sin el paso de instructivo." />

            <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
                <a href="{{ route('admin.pet-instructions.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Crear instructivo</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
