@extends('layouts.landing')

@section('title', "Testimonio de {$testimonial->person_name} y {$testimonial->pet_name}")

@section('content')
@include('landing.header')

<section class="bg-gray-50 py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="mb-8">
            <ol class="flex items-center space-x-2 text-sm text-gray-500">
                <li>
                    <a href="{{ route('testimonials.index') }}" class="hover:text-pink-600 transition">
                        Testimonios
                    </a>
                </li>
                <li>
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                    </svg>
                </li>
                <li class="text-gray-900 font-medium">
                    {{ $testimonial->pet_name }}
                </li>
            </ol>
        </nav>

        <!-- Testimonial Card -->
        <article class="bg-white shadow-2xl rounded-3xl overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-pink-500 to-pink-600 px-8 py-12 text-center">
                <div class="flex justify-center mb-4">
                    <div class="bg-white rounded-full p-4 shadow-lg">
                        <svg class="w-16 h-16 text-pink-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </div>
                <h1 class="text-4xl font-extrabold text-white mb-2">
                    {{ $testimonial->pet_name }}
                </h1>
                <p class="text-pink-100 text-lg">
                    Con {{ $testimonial->person_name }}
                </p>
                @if($testimonial->case_number)
                    <p class="text-pink-200 text-sm mt-2">
                        Caso MMN {{ $testimonial->case_number }}
                    </p>
                @endif
            </div>

            <!-- Content -->
            <div class="px-8 py-12">
                <!-- Rating -->
                <div class="flex justify-center mb-8">
                    <div class="text-5xl">
                        {!! str_repeat('❤️', $testimonial->rating ?? 5) !!}
                    </div>
                </div>

                <!-- Message -->
                <div class="prose prose-lg max-w-none">
                    <blockquote class="border-l-4 border-pink-500 pl-6 italic text-gray-700 text-xl leading-relaxed">
                        {{ $testimonial->public_message }}
                    </blockquote>
                </div>

                <!-- Footer -->
                <div class="mt-12 pt-8 border-t border-gray-200 flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Publicado el</p>
                        <p class="text-gray-900 font-semibold">
                            {{ $testimonial->created_at->format('d \d\e F \d\e Y') }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-gray-500">Compartido por</p>
                        <p class="text-gray-900 font-semibold">
                            {{ $testimonial->person_name }}
                        </p>
                    </div>
                </div>
            </div>
        </article>

        <!-- Share Section -->
        <div class="mt-12 text-center">
            <p class="text-gray-600 mb-4">Compartí esta historia</p>
            <div class="flex justify-center gap-4">
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('testimonials.show', $testimonial)) }}"
                   target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Facebook
                </a>
                <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('testimonials.show', $testimonial)) }}&text={{ urlencode("Testimonio de {$testimonial->person_name} y {$testimonial->pet_name}") }}"
                   target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-sky-500 hover:bg-sky-600 text-white rounded-lg transition">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                    </svg>
                    Twitter
                </a>
                <a href="https://wa.me/?text={{ urlencode("Testimonio de {$testimonial->person_name} y {$testimonial->pet_name}: " . route('testimonials.show', $testimonial)) }}"
                   target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                    </svg>
                    WhatsApp
                </a>
            </div>
        </div>

        <!-- Back to Testimonials -->
        <div class="mt-12 text-center">
            <a href="{{ route('testimonials.index') }}"
               class="inline-flex items-center text-pink-600 hover:text-pink-700 font-semibold transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Ver todos los testimonios
            </a>
        </div>

        <!-- CTA Section -->
        <div class="mt-20">
            <div class="bg-white shadow-xl rounded-2xl px-8 py-12 text-center">
                <h3 class="text-3xl font-bold text-pink-600 mb-4">¿Querés dejar tu testimonio?</h3>
                <p class="text-gray-700 text-lg leading-relaxed mb-8">
                    Tu historia puede dar esperanza a quienes siguen buscando, agradecer a quienes ayudaron,
                    o simplemente sumar tu voz a esta comunidad que no se rinde. 💕
                    <br class="hidden sm:inline">
                    ¡Contanos cómo fue tu experiencia con <strong>Misión Mascota</strong>!
                </p>

                <a href="{{ route('testimonials.create') }}"
                    class="inline-flex items-center px-6 py-4 bg-pink-600 text-white text-xl font-bold rounded-xl shadow hover:bg-pink-700 transition duration-200">
                    <svg class="h-8 w-8 mr-3" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    Compartir mi testimonio
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
