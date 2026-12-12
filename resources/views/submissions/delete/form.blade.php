@extends('layouts.landing')

@section('title', 'Eliminar Publicación de Mascota')

@section('content')
@include('landing.header')

<form method="POST" action="{{ route('admin.submissions.destroy', $formSubmission->id) }}">
    @csrf
    @method('DELETE')

    <div class="max-w-xl mx-auto py-10">
        @include('_validation-errors')

        <div class="bg-white p-6 rounded shadow">
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Eliminar Publicación</h1>

            <p class="mb-2">Estás a punto de eliminar la siguiente publicación:</p>

            <ul class="mb-4 text-sm text-gray-600">
                <li><strong>ID:</strong> {{ $formSubmission->id }}</li>
                <li><strong>Código:</strong> {{ $formSubmission->event_id }}</li>
                <li><strong>Tipo:</strong> {{ $formSubmission->type }}</li>
                <li><strong>Fecha de creación:</strong> {{ $formSubmission->created_at->format('d/m/Y H:i') }}</li>
                <li><strong>Usuario:</strong> {{ $formSubmission->user ?? 'Invitado' }}</li>
            </ul>

            <x-input id="reason" label="Motivo de la eliminación" name="reason" default="" placeholder="Explica por qué se elimina esta publicación" required />

            <div class="mt-6">
                <button type="submit" class="w-full py-3 px-4 bg-red-600 text-white font-semibold rounded hover:bg-red-500 transition">
                    Confirmar Eliminación
                </button>
                <a href="{{ url()->previous() }}" class="block text-center mt-2 text-sm text-gray-600 hover:underline">Cancelar y volver</a>
            </div>

            <p class="mt-4 text-xs text-gray-500">
                Esto oculta el formulario del listado. La publicación creada a partir de él sigue en línea.
            </p>
        </div>
    </div>
</form>

@if(auth()->user()?->hasRole('root'))
    <div class="max-w-xl mx-auto pb-10" x-data="{ confirming: false }">
        <div class="rounded border-2 border-red-500 bg-red-50 p-6">
            <h2 class="text-lg font-bold text-red-800">Zona de peligro</h2>
            <p class="mt-2 text-sm text-red-700">
                Eliminar definitivamente el formulario <strong>{{ $formSubmission->event_id }}</strong>
                @if($formSubmission->reportable_id)
                    y la publicación que creó (ficha de mascota, contacto y ubicación incluidos).
                @else
                    (no tiene publicación asociada).
                @endif
                No se puede deshacer y no queda copia del formulario original.
            </p>

            <button type="button" x-show="! confirming" @click="confirming = true"
                    class="mt-4 w-full py-3 px-4 border-2 border-red-600 text-red-700 font-semibold rounded hover:bg-red-100 transition">
                Eliminar todo definitivamente
            </button>

            <form method="POST" action="{{ route('admin.submissions.purge', $formSubmission->id) }}"
                  x-show="confirming" x-cloak class="mt-4">
                @csrf
                @method('DELETE')

                <label for="purge_reason" class="block text-sm font-semibold text-red-800">Motivo (queda registrado)</label>
                <input type="text" id="purge_reason" name="reason" required maxlength="1000"
                       placeholder="Por qué se purga este formulario"
                       class="mt-1 w-full rounded border-2 border-red-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none">

                <div class="mt-3 flex gap-2">
                    <button type="submit"
                            data-confirm="Se eliminará el formulario y su publicación para siempre. ¿Continuar?"
                            class="flex-1 py-3 px-4 bg-red-600 text-white font-semibold rounded hover:bg-red-500 transition">
                        Sí, eliminar para siempre
                    </button>
                    <button type="button" @click="confirming = false"
                            class="py-3 px-4 text-sm text-gray-600 hover:underline">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
