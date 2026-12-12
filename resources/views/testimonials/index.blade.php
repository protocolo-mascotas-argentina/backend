@extends('layouts.landing')

@section('title', 'Testimonios')

@section('content')
@include('landing.header')

<section class="bg-gray-50 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <h2 class="text-4xl font-extrabold text-pink-600 mb-2">Testimonios que inspiran</h2>
    <p class="text-gray-600 mb-10 text-lg">
        Testimonios que muestran el amor que une a las personas con sus mascotas. Estas historias reflejan cómo <strong>Misión Mascota</strong> fue parte de ese camino. 💕
    </p>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse($testimonials as $testimonial)
            <a href="{{ route('testimonials.show', $testimonial) }}"
               class="bg-white shadow-lg rounded-2xl p-6 text-left flex flex-col justify-between h-full hover:shadow-2xl hover:scale-105 transition-all duration-300 cursor-pointer">
                <div>
                    <div class="text-xl font-semibold text-gray-800">{{ $testimonial->pet_name }}</div>

                    <div class="text-sm text-gray-500 mb-3">
                        Con {{ $testimonial->person_name }}
                        @if($testimonial->case_number)
                            — Caso MMN {{ $testimonial->case_number }}
                        @endif
                    </div>

                    <p class="text-gray-700 mb-4">
                        {{ Str::limit($testimonial->public_message, 150) }}
                    </p>

                    <span class="text-pink-600 font-semibold text-sm hover:underline">
                        Leer más →
                    </span>
                </div>

                <div class="flex items-center justify-between mt-4">
                    <div class="text-pink-600 text-lg">
                        {!! str_repeat('❤️', $testimonial->rating ?? 5) !!}
                    </div>
                    <div class="text-xs text-gray-400">
                        {{ $testimonial->created_at->format('d/m/Y') }}
                    </div>
                </div>
            </a>
            @empty
                <div class="col-span-3 text-gray-500">
                    Aún no hay testimonios publicados.
                </div>
            @endforelse
        </div>

        <div class="mt-12">
            {{ $testimonials->links() }}
        </div>
    </div>

    <div class="mt-20 text-center">
        <div class="bg-white shadow-xl rounded-2xl px-8 py-12 max-w-4xl mx-auto">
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

</section>
@endsection
