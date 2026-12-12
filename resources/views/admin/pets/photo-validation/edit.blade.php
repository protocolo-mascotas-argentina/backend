<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Validación de Fotos - {{ $pet->name }} (ID: {{ $pet->id }})
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    {{-- Success/Error Messages --}}
                    @if (session('success'))
                        <div class="mb-6 p-4 bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200 rounded-lg">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 p-4 bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200 rounded-lg">
                            {{ session('error') }}
                        </div>
                    @endif

                    {{-- Current Photo --}}
                    <div class="mb-8">
                        <h3 class="text-lg font-bold mb-4">Foto Actual</h3>
                        <div class="flex justify-center">
                            @if($postModel && $postModel->getThumbnailURL())
                                <img src="{{ $postModel->getThumbnailURL() }}"
                                     alt="Foto de {{ $pet->name }}"
                                     class="max-w-md rounded-lg shadow-lg">
                            @else
                                <div class="bg-gray-200 dark:bg-gray-700 p-8 rounded-lg">
                                    <p class="text-gray-500 dark:text-gray-400">Sin foto disponible</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Current Status --}}
                    <div class="mb-8">
                        <h3 class="text-lg font-bold mb-4">Estado de Validación</h3>
                        @if($pet->hasInvalidPhoto())
                            <div class="bg-yellow-100 dark:bg-yellow-900 border-l-4 border-yellow-500 p-4 rounded">
                                <div class="flex items-center mb-2">
                                    <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                    <span class="font-bold text-yellow-800 dark:text-yellow-200">⚠ Foto Marcada como Inválida</span>
                                </div>
                                <p class="text-yellow-700 dark:text-yellow-300 mb-2">
                                    <strong>Razón:</strong> {{ $pet->getPhotoInvalidReason() }}
                                </p>
                                <p class="text-sm text-yellow-600 dark:text-yellow-400">
                                    Marcada el: {{ $pet->photo_invalid_at->format('d/m/Y H:i') }}
                                </p>
                            </div>
                        @else
                            <div class="bg-green-100 dark:bg-green-900 border-l-4 border-green-500 p-4 rounded">
                                <div class="flex items-center">
                                    <svg class="w-6 h-6 text-green-600 dark:text-green-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span class="font-bold text-green-800 dark:text-green-200">✅ Foto Válida</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <hr class="my-8 border-gray-300 dark:border-gray-600">

                    {{-- Actions --}}
                    <div class="space-y-6">

                        @if($pet->hasInvalidPhoto())
                            {{-- Approve Button --}}
                            <div>
                                <h3 class="text-lg font-bold mb-4">Aprobar Foto</h3>
                                <form action="{{ route('admin.pets.photo-validation.approve', $pet) }}" method="POST" data-confirm="¿Estás seguro de aprobar esta foto? Se removerá la marca de inválida.">
                                    @csrf
                                    <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">
                                        ✅ Aprobar Foto
                                    </button>
                                </form>
                            </div>
                        @endif

                        {{-- Invalidate Form --}}
                        <div>
                            <h3 class="text-lg font-bold mb-4">{{ $pet->hasInvalidPhoto() ? 'Actualizar' : 'Marcar como' }} Foto Inválida</h3>

                            <form action="{{ route('admin.pets.photo-validation.invalidate', $pet) }}" method="POST" class="space-y-4">
                                @csrf

                                {{-- Quick Reason Buttons --}}
                                <div class="mb-4">
                                    <label class="block text-sm font-medium mb-2">Razones Comunes (Click para usar):</label>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" data-fill-target="#reason" data-fill-value="La foto está muy borrosa y no permite ver claramente las características de la mascota. Por favor, subí una foto más nítida." class="dui-btn dui-btn-neutral dui-btn-sm">
                                            Foto borrosa
                                        </button>
                                        <button type="button" data-fill-target="#reason" data-fill-value="La foto está muy oscura y no se pueden distinguir bien las características de la mascota. Por favor, subí una foto con mejor iluminación." class="dui-btn dui-btn-neutral dui-btn-sm">
                                            Foto oscura
                                        </button>
                                        <button type="button" data-fill-target="#reason" data-fill-value="La foto contiene información personal visible (DNI, dirección, teléfono, patente, etc.). Por seguridad, por favor subí una foto sin esos datos." class="dui-btn dui-btn-neutral dui-btn-sm">
                                            Info personal visible
                                        </button>
                                        <button type="button" data-fill-target="#reason" data-fill-value="La foto no muestra claramente la mascota completa. Por favor, subí una foto donde se vean bien las características distintivas." class="dui-btn dui-btn-neutral dui-btn-sm">
                                            Foto incompleta
                                        </button>
                                        <button type="button" data-fill-target="#reason" data-fill-value="La imagen no corresponde a una foto de mascota. Por favor, subí una foto real de tu mascota." class="dui-btn dui-btn-neutral dui-btn-sm">
                                            No es foto de mascota
                                        </button>
                                    </div>
                                </div>

                                {{-- Reason Textarea --}}
                                <div>
                                    <label for="reason" class="block text-sm font-medium mb-2">
                                        Razón del Rechazo <span class="text-red-500">*</span>
                                    </label>
                                    <textarea
                                        id="reason"
                                        name="reason"
                                        rows="4"
                                        class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white @error('reason') border-red-500 @enderror"
                                        placeholder="Explicá por qué esta foto no es válida (mínimo 10 caracteres)..."
                                        required
                                        minlength="10"
                                        maxlength="1000"
                                    >{{ old('reason', $pet->photo_invalid_reason) }}</textarea>
                                    @error('reason')
                                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        Esta razón será visible para el dueño de la mascota.
                                    </p>
                                </div>

                                {{-- Submit Button --}}
                                <div class="flex gap-4">
                                    <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">
                                        ❌ {{ $pet->hasInvalidPhoto() ? 'Actualizar Razón' : 'Marcar como Inválida' }}
                                    </button>
                                    <a href="{{ route('admin.pets.edit', $pet) }}" class="dui-btn dui-btn-neutral dui-btn-sm">
                                        Volver
                                    </a>
                                </div>
                            </form>
                        </div>

                    </div>

                    <hr class="my-8 border-gray-300 dark:border-gray-600">

                    {{-- Guidelines Link --}}
                    <div class="bg-blue-50 dark:bg-blue-900 p-4 rounded-lg">
                        <h3 class="font-bold text-blue-800 dark:text-blue-200 mb-2">📋 Referencia</h3>
                        <p class="text-blue-700 dark:text-blue-300 mb-3">
                            Consultá la guía oficial de fotos para conocer los criterios de validación.
                        </p>
                        <a href="{{ route('help.photo-guidelines') }}" target="_blank" class="inline-flex items-center text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 font-semibold">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                            Ver Guía de Fotos
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
