@extends('layouts.landing')

@section('title', 'Avistaje de mascota - ' . $sightseeing->getLocationString())

@section('content')

@include('landing.header')

<main class="bg-gray-50 dark:bg-gray-900 min-h-screen py-8">
    <div class="container mx-auto px-4">
        <div class="max-w-4xl mx-auto">

            <!-- Breadcrumb -->
            <nav class="mb-6 text-sm">
                <a href="{{ route('quick-sightseeings.index') }}" class="text-teal-600 dark:text-teal-400 hover:text-teal-700 dark:hover:text-teal-300">
                    Avistajes
                </a>
                <span class="mx-2 text-gray-400">/</span>
                <span class="text-gray-600 dark:text-gray-400">Detalle</span>
            </nav>

            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm overflow-hidden">

                <!-- Photo -->
                @if($photoUrl)
                <div class="relative">
                    <img src="{{ $photoUrl }}"
                         alt="Mascota avistada"
                         class="w-full max-h-[500px] object-contain bg-gray-100 dark:bg-gray-700">
                </div>
                @endif

                <div class="p-6 md:p-8">

                    <!-- Badges -->
                    <div class="flex flex-wrap gap-2 mb-4">
                        @if($sightseeing->species === 'DOG' || $sightseeing->species === 'dog')
                            <span class="inline-flex items-center rounded-full bg-blue-100 dark:bg-blue-900/30 px-3 py-1 text-sm font-medium text-blue-800 dark:text-blue-300">Perro</span>
                        @elseif($sightseeing->species === 'CAT' || $sightseeing->species === 'cat')
                            <span class="inline-flex items-center rounded-full bg-orange-100 dark:bg-orange-900/30 px-3 py-1 text-sm font-medium text-orange-800 dark:text-orange-300">Gato</span>
                        @endif

                        @if($sightseeing->gender === 'M')
                            <span class="inline-flex items-center rounded-full bg-indigo-100 dark:bg-indigo-900/30 px-3 py-1 text-sm font-medium text-indigo-800 dark:text-indigo-300">Macho</span>
                        @elseif($sightseeing->gender === 'F')
                            <span class="inline-flex items-center rounded-full bg-pink-100 dark:bg-pink-900/30 px-3 py-1 text-sm font-medium text-pink-800 dark:text-pink-300">Hembra</span>
                        @endif
                    </div>

                    <!-- Description -->
                    @if($sightseeing->description)
                    <div class="mb-6">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">Descripcion</h2>
                        <p class="text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">{{ $sightseeing->description }}</p>
                    </div>
                    @endif

                    <!-- Details Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <!-- Location -->
                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2 flex items-center gap-2">
                                <svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                Ubicacion
                            </h3>
                            <p class="text-gray-700 dark:text-gray-300 text-sm">{{ $sightseeing->getLocationString() }}</p>
                            @if($sightseeing->gps_latitude && $sightseeing->gps_longitude)
                            <a href="https://www.google.com/maps?q={{ $sightseeing->gps_latitude }},{{ $sightseeing->gps_longitude }}"
                               target="_blank"
                               rel="noopener"
                               class="inline-flex items-center gap-1.5 text-teal-600 dark:text-teal-400 hover:text-teal-700 text-xs mt-2">
                                Ver en Google Maps
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                            @endif
                        </div>

                        <!-- Date -->
                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2 flex items-center gap-2">
                                <svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                Fecha del avistaje
                            </h3>
                            @if($sightseeing->seen_at)
                                <p class="text-gray-700 dark:text-gray-300 text-sm">{{ $sightseeing->seen_at->translatedFormat('d \d\e F \d\e Y, H:i') }}</p>
                                <p class="text-gray-500 dark:text-gray-400 text-xs mt-1">{{ $sightseeing->seen_at->diffForHumans() }}</p>
                            @else
                                <p class="text-gray-500 dark:text-gray-400 text-sm">No especificado</p>
                            @endif
                        </div>
                    </div>

                    <!-- Linked Post -->
                    @if($sightseeing->isLinked() && $sightseeing->linkedPost)
                    <div class="mt-6 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-lg p-4">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Vinculado con publicacion</h3>
                        <p class="text-sm text-gray-700 dark:text-gray-300">
                            Este avistaje fue vinculado con la mascota
                            <strong>{{ $sightseeing->linkedPost->pet_name ?? 'Sin nombre' }}</strong>.
                        </p>
                        @if($sightseeing->linkedPost->petable_id ?? null)
                        <a href="{{ route('pet.profile', $sightseeing->linkedPost->petable_id) }}"
                           class="inline-flex items-center gap-1.5 text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 text-sm mt-2 font-medium">
                            Ver ficha de la mascota
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                            </svg>
                        </a>
                        @endif
                    </div>
                    @endif

                </div>
            </div>

            <!-- Action links -->
            <div class="mt-6 flex flex-col items-center gap-3">
                @if($sightseeing->formSubmission?->event_id)
                <a href="{{ route('submissions.complete', $sightseeing->formSubmission->event_id) }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-teal-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Ver seguimiento y coincidencias
                </a>
                @endif
                <a href="{{ route('quick-sightseeings.index') }}"
                   class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 text-sm font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16l-4-4m0 0l4-4m-4 4h18"/>
                    </svg>
                    Volver a avistajes
                </a>
            </div>

        </div>
    </div>
</main>

@endsection
