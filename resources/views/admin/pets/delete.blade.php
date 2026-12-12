@extends('layouts.admin')

@section('title', 'Eliminar mascota')

@section('content')
<div class="max-w-xl mx-auto py-10 px-4">
    @include('_validation-errors')

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow border border-red-200 dark:border-red-900/50">
        <div class="flex items-center gap-3 mb-4">
            <svg class="w-8 h-8 text-red-600 dark:text-red-400 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Eliminar mascota</h1>
        </div>

        <p class="mb-4 text-gray-700 dark:text-gray-300">
            Esta acción elimina de forma <strong>permanente</strong> la mascota y todo su contenido
            relacionado: publicación, fotos, comparativas, avistajes, mensajes, comentarios,
            credencial, formularios de origen y datos de contacto/ubicación no compartidos.
            <strong>No se puede deshacer.</strong>
        </p>

        <div class="flex items-center gap-4 mb-6 p-3 rounded-md bg-gray-50 dark:bg-gray-900/50">
            @if ($thumbnailUrl)
                <img src="{{ $thumbnailUrl }}" alt="Foto de {{ $pet->name }}" class="w-16 h-16 rounded-md object-cover flex-none">
            @endif
            <ul class="text-sm text-gray-600 dark:text-gray-400">
                <li><strong>ID:</strong> {{ $pet->id }}</li>
                <li><strong>Nombre:</strong> {{ $pet->name ?? 'S/D' }}</li>
                <li><strong>Especie:</strong> {{ $pet->species }}</li>
                <li><strong>Raza:</strong> {{ $pet->breed ?? 'S/D' }}</li>
            </ul>
        </div>

        <form method="POST" action="{{ route('admin.pets.destroy', $pet) }}">
            @csrf
            @method('DELETE')

            <div class="mb-4">
                <label for="reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Motivo de la eliminación
                </label>
                <textarea id="reason" name="reason" rows="3" required maxlength="1000"
                    placeholder="Explica por qué se elimina esta mascota"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-red-500 focus:ring-red-500">{{ old('reason') }}</textarea>
            </div>

            <div class="mb-6">
                <label for="confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Escribe <span class="font-mono font-bold text-red-600 dark:text-red-400">ELIMINAR</span> para confirmar
                </label>
                <input id="confirmation" name="confirmation" type="text" required autocomplete="off"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-red-500 focus:ring-red-500">
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                    class="dui-btn dui-btn-error dui-btn-sm flex-1">
                    Confirmar eliminación
                </button>
                <a href="{{ route('admin.pets.edit', $pet) }}"
                    class="py-3 px-4 text-sm text-gray-600 dark:text-gray-400 hover:underline">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
