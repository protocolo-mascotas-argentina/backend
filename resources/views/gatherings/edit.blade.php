@extends('layouts.admin')

@section('title', 'Editar ' . $gathering->name)

@section('content')
    @include('landing.header')

    <div class="max-w-3xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Editar Agrupación</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                Actualiza la información de {{ $gathering->name }}.
            </p>
        </div>

        <a href="{{ route('gatherings.instagram.edit', $gathering) }}" data-gathering-instagram-link
           class="mb-6 flex items-center justify-between gap-4 rounded-lg bg-white p-6 shadow-md hover:ring-2 hover:ring-indigo-500 dark:bg-gray-800">
            <span>
                <span class="block font-semibold text-gray-900 dark:text-white">Instagram de Misión Mascota</span>
                <span class="block text-sm text-gray-600 dark:text-gray-300">
                    @if ($gathering->instagram_collab_opted_in_at)
                        Colaboran como {{ '@'.$gathering->instagram_handle }}{{ $gathering->instagram_paused_at ? ' (pausado)' : '' }}.
                    @else
                        Reciban invitaciones para compartir los casos de su zona que publicamos.
                    @endif
                </span>
            </span>
            <span class="text-indigo-600 dark:text-indigo-400" aria-hidden="true">→</span>
        </a>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <form action="{{ route('gatherings.update', $gathering) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- Name --}}
                <div class="mb-6">
                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Nombre de la agrupación <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $gathering->name) }}"
                        required
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('name') border-red-500 @enderror"
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="mb-6">
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Descripción
                    </label>
                    <textarea
                        name="description"
                        id="description"
                        rows="4"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('description') border-red-500 @enderror"
                    >{{ old('description', $gathering->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Zone --}}
                <div class="mb-6">
                    <label for="zone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Zona de operación
                    </label>
                    <input
                        type="text"
                        name="zone"
                        id="zone"
                        value="{{ old('zone', $gathering->zone) }}"
                        placeholder="ej: Capital Federal, Buenos Aires - Zona Norte"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('zone') border-red-500 @enderror"
                    >
                    @error('zone')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Avatar --}}
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Logo / Avatar
                    </label>

                    @if ($gathering->hasMedia('avatar'))
                        <div class="mb-4">
                            <img
                                src="{{ $gathering->getFirstMediaUrl('avatar', 'thumb') }}"
                                alt="{{ $gathering->name }}"
                                class="w-32 h-32 rounded-full object-cover border-4 border-gray-200 dark:border-gray-700"
                            >
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Avatar actual</p>
                        </div>
                    @endif

                    <input
                        type="file"
                        name="avatar"
                        id="avatar"
                        accept="image/*"
                        class="w-full text-sm text-gray-900 border border-gray-300 rounded-md cursor-pointer bg-gray-50 dark:text-gray-400 focus:outline-none dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 @error('avatar') border-red-500 @enderror"
                    >
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        @if ($gathering->hasMedia('avatar'))
                            Subí una nueva imagen para reemplazar la actual.
                        @else
                            Tamaño máximo: 2MB. Formatos: JPG, PNG, WebP.
                        @endif
                    </p>
                    @error('avatar')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Contact Information --}}
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Información de Contacto</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Email --}}
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Email
                            </label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                value="{{ old('email', $gathering->email) }}"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('email') border-red-500 @enderror"
                            >
                            @error('email')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- WhatsApp --}}
                        <div>
                            <label for="whatsapp" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                WhatsApp
                            </label>
                            <input
                                type="text"
                                name="whatsapp"
                                id="whatsapp"
                                value="{{ old('whatsapp', $gathering->whatsapp) }}"
                                placeholder="+54 9 11 1234-5678"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('whatsapp') border-red-500 @enderror"
                            >
                            @error('whatsapp')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Facebook --}}
                        <div>
                            <label for="facebook_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Facebook URL
                            </label>
                            <input
                                type="url"
                                name="facebook_url"
                                id="facebook_url"
                                value="{{ old('facebook_url', $gathering->facebook_url) }}"
                                placeholder="https://facebook.com/..."
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('facebook_url') border-red-500 @enderror"
                            >
                            @error('facebook_url')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Instagram --}}
                        <div>
                            <label for="instagram_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Instagram URL
                            </label>
                            <input
                                type="url"
                                name="instagram_url"
                                id="instagram_url"
                                value="{{ old('instagram_url', $gathering->instagram_url) }}"
                                placeholder="https://instagram.com/..."
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('instagram_url') border-red-500 @enderror"
                            >
                            @error('instagram_url')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Website --}}
                        <div class="md:col-span-2">
                            <label for="website" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Sitio Web
                            </label>
                            <input
                                type="url"
                                name="website"
                                id="website"
                                value="{{ old('website', $gathering->website) }}"
                                placeholder="https://..."
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white @error('website') border-red-500 @enderror"
                            >
                            @error('website')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Submit Buttons --}}
                <div class="flex items-center justify-between pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button
                        type="submit"
                        form="delete-form"
                        data-confirm="¿Estás seguro de que quieres eliminar esta agrupación?"
                        class="px-4 py-2 text-red-600 hover:text-red-700 font-medium dark:text-red-400 dark:hover:text-red-300"
                    >
                        Eliminar Agrupación
                    </button>

                    <div class="flex items-center gap-4">
                        <a
                            href="{{ route('gatherings.show', $gathering) }}"
                            class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-600"
                        >
                            Cancelar
                        </a>
                        <button
                            type="submit"
                            class="px-6 py-2 bg-indigo-600 text-white font-medium rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:bg-indigo-500 dark:hover:bg-indigo-600"
                        >
                            Guardar Cambios
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Delete Form --}}
        <form id="delete-form" action="{{ route('gatherings.destroy', $gathering) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
@endsection
