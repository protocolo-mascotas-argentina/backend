@extends('layouts.landing')

@section('title', 'Avistajes de mascotas')

@section('content')

@include('landing.header')

<!-- Hero Section -->
<header class="bg-gradient-to-br from-teal-500 via-teal-600 to-teal-700 text-white py-16 relative overflow-hidden">
    <div class="absolute inset-0 bg-black/10"></div>
    <div class="container mx-auto px-4 relative z-10">
        <div class="max-w-3xl mx-auto text-center">
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-white/20 backdrop-blur-sm rounded-full text-sm font-medium mb-6">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                Avistajes de la comunidad
            </div>
            <h1 class="text-5xl md:text-6xl font-extrabold mb-6 tracking-tight">
                Mascotas avistadas
            </h1>
            <p class="text-xl md:text-2xl text-white/90 leading-relaxed">
                Reportes de mascotas vistas en la calle por la comunidad
            </p>
        </div>
    </div>
</header>

<!-- Content Section -->
<main class="bg-gray-50 dark:bg-gray-900 min-h-screen py-12">
    <div class="container mx-auto px-4">
        @if($sightseeings->count() > 0)
            <div class="max-w-7xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach($sightseeings as $sightseeing)
                        <article class="group bg-white dark:bg-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
                            @php
                                $photoUrl = $sightseeing->getPrimaryPhotoUrl();
                            @endphp

                            @if($photoUrl)
                                <a href="{{ route('quick-sightseeings.show', $sightseeing) }}" class="block relative overflow-hidden aspect-[16/10]">
                                    <img src="{{ $photoUrl }}"
                                         alt="Mascota avistada"
                                         class="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-300"
                                         loading="lazy">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                    <div class="absolute top-3 left-3">
                                        @if($sightseeing->species === 'DOG' || $sightseeing->species === 'dog')
                                            <span class="inline-flex items-center rounded-full bg-blue-100/90 backdrop-blur-sm px-2.5 py-1 text-xs font-medium text-blue-800">Perro</span>
                                        @elseif($sightseeing->species === 'CAT' || $sightseeing->species === 'cat')
                                            <span class="inline-flex items-center rounded-full bg-orange-100/90 backdrop-blur-sm px-2.5 py-1 text-xs font-medium text-orange-800">Gato</span>
                                        @endif
                                    </div>
                                </a>
                            @else
                                <a href="{{ route('quick-sightseeings.show', $sightseeing) }}" class="block relative overflow-hidden aspect-[16/10] bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                                    <svg class="w-16 h-16 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <div class="absolute top-3 left-3">
                                        @if($sightseeing->species === 'DOG' || $sightseeing->species === 'dog')
                                            <span class="inline-flex items-center rounded-full bg-blue-100/90 px-2.5 py-1 text-xs font-medium text-blue-800">Perro</span>
                                        @elseif($sightseeing->species === 'CAT' || $sightseeing->species === 'cat')
                                            <span class="inline-flex items-center rounded-full bg-orange-100/90 px-2.5 py-1 text-xs font-medium text-orange-800">Gato</span>
                                        @endif
                                    </div>
                                </a>
                            @endif

                            <div class="p-6">
                                <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400 mb-3">
                                    @if($sightseeing->seen_at)
                                    <time datetime="{{ $sightseeing->seen_at->format('Y-m-d') }}" class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        {{ $sightseeing->seen_at->translatedFormat('d/m/Y H:i') }}
                                    </time>
                                    @endif
                                    @if($sightseeing->getLocationString() !== 'Sin ubicación')
                                    <span>·</span>
                                    <span class="flex items-center gap-1.5 truncate">
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        {{ Str::limit($sightseeing->getLocationString(), 30) }}
                                    </span>
                                    @endif
                                </div>

                                <p class="text-gray-600 dark:text-gray-400 mb-4 line-clamp-3 leading-relaxed">
                                    {{ Str::limit($sightseeing->description, 150) ?: 'Sin descripción' }}
                                </p>

                                <a href="{{ route('quick-sightseeings.show', $sightseeing) }}"
                                   class="inline-flex items-center gap-2 text-teal-600 dark:text-teal-400 hover:text-teal-700 dark:hover:text-teal-300 font-semibold text-sm group-hover:gap-3 transition-all">
                                    Ver detalle
                                    <svg class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-12">
                    {{ $sightseeings->links() }}
                </div>
            </div>
        @else
            <div class="max-w-2xl mx-auto">
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-12 text-center">
                    <svg class="w-16 h-16 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <p class="text-gray-600 dark:text-gray-400 text-lg">
                        No hay avistajes disponibles en este momento.
                    </p>
                </div>
            </div>
        @endif
    </div>
</main>

@endsection
