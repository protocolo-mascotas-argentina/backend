@extends('layouts.admin')

@section('title', 'Renombrar mascota')

@section('content')
<div class="max-w-xl mx-auto py-10 px-4">
    @include('_validation-errors')

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow border border-amber-200 dark:border-amber-900/50">
        <div class="flex items-center gap-3 mb-4">
            <svg class="w-8 h-8 text-amber-600 dark:text-amber-400 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
            </svg>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Renombrar mascota</h1>
        </div>

        <p class="mb-4 text-gray-700 dark:text-gray-300">
            El nombre identifica a la mascota en toda la plataforma. Renombrarla
            actualiza el nombre en la <strong>ficha de la mascota</strong> y en su
            <strong>publicación</strong> (perdida / encontrada / avistada). El
            formulario de origen se conserva sin cambios. La acción queda
            <strong>registrada en la auditoría</strong>.
        </p>

        <div class="flex items-center gap-4 mb-6 p-3 rounded-md bg-gray-50 dark:bg-gray-900/50">
            @if ($thumbnailUrl)
                <img src="{{ $thumbnailUrl }}" alt="Foto de {{ $pet->name }}" class="w-16 h-16 rounded-md object-cover flex-none">
            @endif
            <ul class="text-sm text-gray-600 dark:text-gray-400">
                <li><strong>ID:</strong> {{ $pet->id }}</li>
                <li><strong>Nombre actual:</strong> {{ $pet->name ?? 'S/D' }}</li>
                <li><strong>Especie:</strong> {{ $pet->species }}</li>
                <li><strong>Raza:</strong> {{ $pet->breed ?? 'S/D' }}</li>
            </ul>
        </div>

        <form method="POST" action="{{ route('admin.pets.rename', $pet) }}">
            @csrf

            <div class="mb-4">
                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Nuevo nombre
                </label>
                <input id="name" name="name" type="text" required autocomplete="off" maxlength="255"
                    value="{{ old('name') }}"
                    placeholder="Nuevo nombre de la mascota"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-amber-500 focus:ring-amber-500">
            </div>

            <div class="mb-6">
                <label for="reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Motivo del cambio
                </label>
                <textarea id="reason" name="reason" rows="3" required maxlength="1000"
                    placeholder="Explica por qué se renombra esta mascota"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-amber-500 focus:ring-amber-500">{{ old('reason') }}</textarea>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                    class="dui-btn dui-btn-warning dui-btn-sm flex-1">
                    Confirmar renombrado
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
