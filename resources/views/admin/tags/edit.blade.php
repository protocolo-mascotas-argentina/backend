@extends('layouts.dashboard')

@section('title', 'Editar etiqueta - Misión Mascota')

@section('heading', 'Editar etiqueta')
@section('subheading', 'Slug actual: '.$tag->slug)

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.tags.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver a etiquetas</a>
    </div>

    <x-dashboard.panel title="Datos de la etiqueta"
                       subtitle="Al cambiar el nombre se regenera el slug, y los enlaces viejos dejan de resolver">
        <form action="{{ route('admin.tags.update', $tag->id) }}" method="POST" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <x-dashboard.input
                name="name"
                label="Nombre de la etiqueta"
                required
                class="max-w-md"
                :value="$tag->name" />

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
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar cambios</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
