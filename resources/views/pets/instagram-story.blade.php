@extends('layouts.landing')

@section('title', "Instagram Story - {$pet->name}")

@section('content')

@include('landing.header')

<div class="bg-gray-100 dark:bg-gray-900 min-h-screen py-8">
    <div class="container mx-auto px-3">

        <div class="max-w-2xl mx-auto">
            <h1 class="text-3xl font-bold mb-4 text-gray-900 dark:text-gray-100">📸 Imagen para Instagram Story/Reel</h1>

            <p class="text-gray-700 dark:text-gray-300 mb-6">
                Descargá la imagen optimizada para Instagram Stories y compartila en tus redes para ayudarnos a encontrar a <strong>{{ $pet->name }}</strong>.
            </p>

            <!-- Info card -->
            <div class="mb-6 bg-blue-50 dark:bg-blue-900/30 border-l-4 border-blue-500 dark:border-blue-400 p-4 rounded">
                <h3 class="text-base font-bold text-blue-900 dark:text-blue-200 mb-2">ℹ️ Acerca de esta imagen</h3>
                <ul class="list-disc list-inside space-y-1 text-sm text-blue-900 dark:text-blue-200">
                    <li>Tamaño optimizado: 1080x1920px (formato Instagram Story)</li>
                    <li>Incluye foto de {{ $pet->name }}, ubicación y fecha</li>
                    <li>Diseño adaptado al tipo de publicación ({{ $postType === 'lost' ? 'perdido' : ($postType === 'found' ? 'encontrado' : 'avistado') }})</li>
                </ul>
            </div>

            <!-- Download button -->
            <div class="mb-6 flex flex-col sm:flex-row gap-4">
                <a
                    href="{{ route('admin.pets.instagram-story-download', $pet) }}"
                    class="bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-black py-6 px-12 rounded-2xl transition transform hover:scale-105 shadow-xl text-xl text-center"
                    download
                >
                    📥 Descargar Imagen para Instagram
                </a>

                <a
                    href="{{ route('pet.profile', $pet) }}"
                    class="bg-gray-500 hover:bg-gray-600 dark:bg-gray-600 dark:hover:bg-gray-700 text-white font-semibold py-4 px-8 rounded-lg transition text-center self-center"
                >
                    ← Volver al perfil
                </a>
            </div>

            <!-- Instructions -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-gray-100">📱 Cómo compartir en Instagram</h2>
                <ol class="list-decimal list-inside space-y-3 text-gray-700 dark:text-gray-300">
                    <li>Descargá la imagen usando el botón verde de arriba</li>
                    <li>Abrí Instagram en tu teléfono</li>
                    <li>Tocá el ícono "+" y seleccioná "Historia" o "Story"</li>
                    <li>Seleccioná la imagen que descargaste de tu galería</li>
                    <li>¡Publicá y ayudá a difundir!</li>
                </ol>
            </div>

            <!-- Preview info -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-gray-900 dark:text-gray-100">Vista previa de la información</h2>
                <div class="space-y-3 text-gray-700 dark:text-gray-300">
                    <div class="flex items-start gap-3">
                        <span class="font-semibold min-w-[120px]">Tipo:</span>
                        <span class="px-3 py-1 rounded-full text-sm font-bold text-white" style="background-color: {{ $postType === 'lost' ? '#DC2626' : ($postType === 'found' ? '#059669' : '#2563EB') }};">
                            {{ $titleText }}
                        </span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="font-semibold min-w-[120px]">Mascota:</span>
                        <span>{{ $pet->name }} {{ $pet->getGenderEmoji() }}</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="font-semibold min-w-[120px]">Ubicación:</span>
                        <span>{{ $post->location->zone }}, {{ $post->location->state }}</span>
                    </div>
                    @if($postType === 'lost' && $post->lost_at)
                    <div class="flex items-start gap-3">
                        <span class="font-semibold min-w-[120px]">Fecha:</span>
                        <span>Se perdió el {{ $post->lost_at->format('d/m/Y') }}</span>
                    </div>
                    @elseif($postType === 'found' && $post->found_at)
                    <div class="flex items-start gap-3">
                        <span class="font-semibold min-w-[120px]">Fecha:</span>
                        <span>Se encontró el {{ $post->found_at->format('d/m/Y') }}</span>
                    </div>
                    @elseif($postType === 'seen' && $post->seen_at)
                    <div class="flex items-start gap-3">
                        <span class="font-semibold min-w-[120px]">Fecha:</span>
                        <span>Se vio el {{ $post->seen_at->format('d/m/Y') }}</span>
                    </div>
                    @endif
                    <div class="flex items-start gap-3">
                        <span class="font-semibold min-w-[120px]">Caso:</span>
                        <span>MMN {{ str_pad($pet->id, 4, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

@endsection
