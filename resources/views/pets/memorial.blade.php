@extends('layouts.landing')

@section('title', "{$pet->name} - En memoria")

@push('head')
<style @cspNonce>
html { scroll-behavior: smooth; }

/* Rainbow gradient background */
.rainbow-gradient {
    background: linear-gradient(135deg,
        rgba(255, 182, 193, 0.3) 0%,
        rgba(255, 218, 185, 0.3) 16%,
        rgba(255, 255, 186, 0.3) 32%,
        rgba(186, 255, 201, 0.3) 48%,
        rgba(186, 225, 255, 0.3) 64%,
        rgba(221, 186, 255, 0.3) 80%,
        rgba(255, 182, 193, 0.3) 100%
    );
    background-size: 200% 200%;
    animation: rainbow-shift 15s ease infinite;
}

@keyframes rainbow-shift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

.dark .rainbow-gradient {
    background: linear-gradient(135deg,
        rgba(139, 69, 78, 0.2) 0%,
        rgba(139, 100, 69, 0.2) 16%,
        rgba(139, 139, 69, 0.2) 32%,
        rgba(69, 139, 83, 0.2) 48%,
        rgba(69, 106, 139, 0.2) 64%,
        rgba(100, 69, 139, 0.2) 80%,
        rgba(139, 69, 78, 0.2) 100%
    );
}

/* Floating clouds animation */
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-20px); }
}

.float-animation {
    animation: float 6s ease-in-out infinite;
}

/* Soft glow effect */
.soft-glow {
    box-shadow: 0 0 30px rgba(255, 255, 255, 0.5);
}

.dark .soft-glow {
    box-shadow: 0 0 30px rgba(255, 255, 255, 0.2);
}

/* Heart pulse animation */
@keyframes heart-pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

.heart-pulse {
    animation: heart-pulse 2s ease-in-out infinite;
}
</style>
@endpush

@section('content')

@include('landing.header')

<div class="rainbow-gradient min-h-screen">
    <div class="container mx-auto py-12 px-4">

        <!-- Memorial Card -->
        <div class="max-w-4xl mx-auto">

            <!-- Header with Rainbow Bridge Icon -->
            <div class="text-center mb-8 float-animation">
                <div class="inline-block">
                    <svg class="w-24 h-24 mx-auto mb-4 text-purple-400 dark:text-purple-300" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v6h-2zm0 8h2v2h-2z"/>
                    </svg>
                </div>
                <h1 class="text-4xl md:text-5xl font-bold text-gray-800 dark:text-gray-100 mb-2">
                    Cruzó el Arcoíris
                </h1>
                <p class="text-xl text-gray-600 dark:text-gray-300">En memoria de {{ $pet->name ?? 'una mascota querida' }}</p>
            </div>

            <!-- Main Memorial Card -->
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden soft-glow">

                <!-- Pet Photo -->
                @if($pet->getMedia()->count() > 0)
                <div class="relative">
                    <img
                        src="{{ $pet->getFirstMediaUrl() }}"
                        alt="{{ $pet->name }}"
                        class="w-full h-96 object-cover"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>
                </div>
                @endif

                <!-- Memorial Content -->
                <div class="p-8 md:p-12">

                    <!-- Pet Name -->
                    <div class="text-center mb-8">
                        <h2 class="text-5xl font-bold text-gray-900 dark:text-white mb-2">
                            {{ $pet->name ?? 'Mascota Querida' }}
                        </h2>
                        <div class="flex items-center justify-center gap-2 text-2xl text-gray-600 dark:text-gray-300 mb-4">
                            <span>{{ $pet->getPetEmoji() }}</span>
                            <span>MMN {{ $pet->id }}</span>
                        </div>
                    </div>

                    <!-- Separator with Hearts -->
                    <div class="flex items-center justify-center gap-4 mb-8">
                        <div class="h-px bg-gradient-to-r from-transparent via-pink-300 to-transparent flex-1"></div>
                        <span class="text-3xl heart-pulse">💜</span>
                        <div class="h-px bg-gradient-to-r from-transparent via-pink-300 to-transparent flex-1"></div>
                    </div>

                    <!-- Details Grid -->
                    <div class="grid md:grid-cols-2 gap-6 mb-8">

                        @if($pet->breed)
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-xl p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Raza</div>
                            <div class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $pet->breed }}</div>
                        </div>
                        @endif

                        @if($pet->gender)
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-xl p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Sexo</div>
                            <div class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                                {{ $pet->getGenderEmoji() }} {{ $pet->getGenderText() }}
                            </div>
                        </div>
                        @endif

                        @if($pet->getCoatColorsCount() > 0)
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-xl p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Colores</div>
                            <div class="flex gap-2">
                                @if($pet->coat_color_1)
                                    <div class="w-8 h-8 rounded-full border-2 border-white shadow" style="background-color: {{ $pet->coat_color_1 }}"></div>
                                @endif
                                @if($pet->coat_color_2)
                                    <div class="w-8 h-8 rounded-full border-2 border-white shadow" style="background-color: {{ $pet->coat_color_2 }}"></div>
                                @endif
                                @if($pet->coat_color_3)
                                    <div class="w-8 h-8 rounded-full border-2 border-white shadow" style="background-color: {{ $pet->coat_color_3 }}"></div>
                                @endif
                            </div>
                        </div>
                        @endif

                        @if($post && $post->location)
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-xl p-4">
                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Zona</div>
                            <div class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                                {{ $post->location->zone ?? $post->location->state }}
                            </div>
                        </div>
                        @endif

                    </div>

                    <!-- Dates -->
                    @if($post)
                    <div class="bg-gradient-to-r from-purple-50 to-pink-50 dark:from-purple-900/20 dark:to-pink-900/20 rounded-xl p-6 mb-8">
                        <div class="grid md:grid-cols-2 gap-4 text-center">
                            @if($postType === 'lost' && $post->lost_at)
                            <div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Última vez visto</div>
                                <div class="text-xl font-bold text-gray-800 dark:text-gray-100">
                                    {{ $post->lost_at->format('d/m/Y') }}
                                </div>
                            </div>
                            @elseif($postType === 'found' && $post->found_at)
                            <div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Encontrado</div>
                                <div class="text-xl font-bold text-gray-800 dark:text-gray-100">
                                    {{ $post->found_at->format('d/m/Y') }}
                                </div>
                            </div>
                            @endif

                            @if($post->created_at)
                            <div>
                                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Publicado</div>
                                <div class="text-xl font-bold text-gray-800 dark:text-gray-100">
                                    {{ $post->created_at->format('d/m/Y') }}
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Description/Notes -->
                    @if($pet->description)
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-3">Descripción</h3>
                        <p class="text-gray-700 dark:text-gray-300 leading-relaxed">
                            {{ $pet->description }}
                        </p>
                    </div>
                    @endif

                    <!-- Memorial Message -->
                    <div class="text-center p-8 bg-gradient-to-br from-purple-100 to-pink-100 dark:from-purple-900/30 dark:to-pink-900/30 rounded-2xl">
                        <p class="text-lg italic text-gray-700 dark:text-gray-200 leading-relaxed mb-4">
                            "Hasta que nos volvamos a encontrar al otro lado del arcoíris,
                            donde no hay dolor, solo amor infinito."
                        </p>
                        <div class="flex justify-center gap-2 text-3xl">
                            <span>🌈</span>
                            <span class="heart-pulse">💜</span>
                            <span>🐾</span>
                        </div>
                    </div>

                    <!-- Back Button -->
                    <div class="mt-8 text-center">
                        <a
                            href="{{ url('/') }}"
                            class="inline-flex items-center gap-2 px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white font-semibold rounded-full transition-colors duration-200 shadow-lg hover:shadow-xl"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            Volver al inicio
                        </a>
                    </div>

                </div>

            </div>

            <!-- Footer Quote -->
            <div class="text-center mt-12 text-gray-600 dark:text-gray-300">
                <p class="text-sm italic">
                    En Misión Mascota honramos la memoria de todas las mascotas que cruzaron el arcoíris.
                </p>
            </div>

        </div>

    </div>
</div>

@endsection
