@extends('layouts.landing')

@section('title', 'Gracias por tu Testimonio')

@section('content')
@include('landing.header')

<section class="bg-gradient-to-b from-pink-50 to-white dark:from-gray-900 dark:to-gray-800 py-20">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Success Animation -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center justify-center w-32 h-32 bg-green-100 dark:bg-green-900/30 rounded-full mb-6 animate-bounce">
                <svg class="w-16 h-16 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>

            <h1 class="text-4xl md:text-5xl font-extrabold text-gray-900 dark:text-gray-100 mb-4">
                ¡Gracias por tu Testimonio! 💖
            </h1>
            <p class="text-xl text-gray-600 dark:text-gray-400">
                Tu historia ha sido recibida con éxito
            </p>
        </div>

        <!-- Info Card -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl overflow-hidden mb-8">
            <div class="bg-gradient-to-r from-pink-500 to-pink-600 px-8 py-6">
                <h2 class="text-2xl font-bold text-white">¿Qué sigue ahora?</h2>
            </div>

            <div class="p-8">
                <div class="space-y-6">
                    <!-- Step 1 -->
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 bg-pink-100 dark:bg-pink-900/30 rounded-full">
                                <span class="text-2xl font-bold text-pink-600 dark:text-pink-400">1</span>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">
                                Revisión del equipo
                            </h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Nuestro equipo revisará tu testimonio para asegurarse de que cumple con nuestras directrices de publicación.
                                Este proceso suele tomar entre 24 y 48 horas.
                            </p>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 bg-pink-100 dark:bg-pink-900/30 rounded-full">
                                <span class="text-2xl font-bold text-pink-600 dark:text-pink-400">2</span>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">
                                Publicación
                            </h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Una vez aprobado, tu testimonio será publicado en nuestra galería de historias.
                                Podrás compartirlo en redes sociales para inspirar a otros.
                            </p>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 bg-pink-100 dark:bg-pink-900/30 rounded-full">
                                <span class="text-2xl font-bold text-pink-600 dark:text-pink-400">3</span>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">
                                Inspira a la comunidad
                            </h3>
                            <p class="text-gray-600 dark:text-gray-400">
                                Tu historia ayudará a otras familias que están pasando por situaciones similares,
                                dándoles esperanza y fuerza para seguir adelante.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Testimonial Preview -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 mb-8">
            <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                <svg class="w-6 h-6 mr-2 text-pink-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                Vista previa de tu testimonio
            </h3>

            <div class="border-l-4 border-pink-500 pl-6">
                <div class="mb-4">
                    <div class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $testimonial->pet_name }}</div>
                    <div class="text-gray-600 dark:text-gray-400 mt-1">
                        Con {{ $testimonial->person_name }}
                        @if($testimonial->case_number)
                            — Caso MMN {{ $testimonial->case_number }}
                        @endif
                    </div>
                </div>

                @if($testimonial->rating)
                    <div class="text-3xl mb-4">
                        {!! str_repeat('❤️', $testimonial->rating) !!}
                    </div>
                @endif

                <p class="text-gray-700 dark:text-gray-300 leading-relaxed italic">
                    "{{ $testimonial->public_message }}"
                </p>
            </div>

            <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-500 dark:text-gray-400">Estado:</span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">
                        ⏳ Pendiente de aprobación
                    </span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ route('testimonials.index') }}"
               class="inline-flex items-center justify-center px-6 py-3 bg-pink-600 hover:bg-pink-700 text-white font-semibold rounded-xl shadow-lg transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
                Ver todos los testimonios
            </a>

            <a href="{{ url('/') }}"
               class="inline-flex items-center justify-center px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white font-semibold rounded-xl shadow-lg transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Volver al inicio
            </a>
        </div>

        <!-- Thank You Message -->
        <div class="mt-12 text-center">
            <div class="inline-block bg-gradient-to-r from-pink-500 to-purple-600 text-white rounded-2xl px-8 py-6 shadow-xl">
                <p class="text-lg font-semibold mb-2">
                    ¡Tu voz importa!
                </p>
                <p class="text-pink-100">
                    Gracias por ser parte de la comunidad de Misión Mascota 💖
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
