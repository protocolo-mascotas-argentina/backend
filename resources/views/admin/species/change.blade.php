@extends('layouts.admin')

@section('title', 'Corregir especie')

@section('content')
<div class="max-w-xl mx-auto py-10 px-4">
    @include('_validation-errors')

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow border border-amber-200 dark:border-amber-900/50">
        <div class="flex items-center gap-3 mb-4">
            <svg class="w-8 h-8 text-amber-600 dark:text-amber-400 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"></path>
            </svg>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Corregir especie</h1>
        </div>

        <p class="mb-4 text-gray-700 dark:text-gray-300">
            Usalo cuando el caso se cargó con el formulario de la especie equivocada.
            @if ($isPublished)
                Se corrige la especie en la <strong>ficha de la mascota</strong>, en su
                <strong>publicación</strong>, en su credencial y en el <strong>tipo del formulario</strong>
                de origen (sus datos quedan sin cambios). Si la raza pertenece a la otra especie se quita,
                y se eliminan las comparativas con mascotas de la especie anterior, salvo las que ya
                tienen un caso abierto.
            @else
                El formulario todavía no se publicó: solo cambia su <strong>tipo</strong>, y al procesarlo
                se publicará con la especie correcta. Sus datos quedan sin cambios.
            @endif
            La acción queda <strong>registrada en la auditoría</strong>.
        </p>

        <div class="flex items-center gap-4 mb-6 p-3 rounded-md bg-gray-50 dark:bg-gray-900/50">
            @if ($thumbnailUrl)
                <img src="{{ $thumbnailUrl }}" alt="Foto de {{ $name }}" class="w-16 h-16 rounded-md object-cover flex-none">
            @endif
            <ul class="text-sm text-gray-600 dark:text-gray-400">
                <li><strong>{{ $title }}</strong></li>
                <li><strong>Nombre:</strong> {{ $name ?: 'S/D' }}</li>
                <li><strong>Especie actual:</strong> {{ $currentSpecies?->label() ?? 'S/D' }}</li>
                <li><strong>Raza:</strong> {{ $breed ?: 'S/D' }}</li>
            </ul>
        </div>

        <form method="POST" action="{{ $action }}">
            @csrf

            <fieldset class="mb-4">
                <legend class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Especie correcta
                </legend>
                <div class="flex flex-wrap gap-4">
                    @foreach ($speciesOptions as $value => $label)
                        <label class="inline-flex items-center gap-2 text-gray-800 dark:text-gray-200">
                            <input type="radio" name="species" value="{{ $value }}" required
                                @checked(old('species', count($speciesOptions) === 1 ? $value : null) === $value)
                                class="text-amber-600 focus:ring-amber-500 dark:bg-gray-700 dark:border-gray-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="mb-6">
                <label for="reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Motivo del cambio
                </label>
                <textarea id="reason" name="reason" rows="3" required maxlength="1000"
                    placeholder="Explicá por qué se corrige la especie"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-amber-500 focus:ring-amber-500">{{ old('reason') }}</textarea>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="dui-btn dui-btn-warning dui-btn-sm flex-1">
                    Confirmar corrección
                </button>
                <a href="{{ $cancelUrl }}"
                    class="py-3 px-4 text-sm text-gray-600 dark:text-gray-400 hover:underline">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
