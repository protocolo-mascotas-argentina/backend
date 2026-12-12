@extends('layouts.landing')

@section('title', 'Dejar un Testimonio')

@push('head')
<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
<style @cspNonce>
    .form-progress {
        transition: width 0.3s ease;
    }
    .rating-option {
        transition: all 0.2s;
    }
    .rating-option:hover {
        transform: scale(1.05);
    }
</style>
@endpush

@section('content')
@include('landing.header')

<section class="bg-gradient-to-b from-pink-50 to-white dark:from-gray-900 dark:to-gray-800 py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Progress Indicator -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-2">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Progreso del formulario</span>
                <span id="progress-text" class="text-sm font-medium text-pink-600 dark:text-pink-400">0%</span>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div id="progress-bar" class="form-progress bg-pink-600 h-2 rounded-full" style="width: 0%"></div>
            </div>
        </div>

        <!-- Header -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-pink-100 dark:bg-pink-900/30 rounded-full mb-4">
                <svg class="w-10 h-10 text-pink-600 dark:text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
            </div>
            <h1 class="text-4xl md:text-5xl font-extrabold text-gray-900 dark:text-gray-100 mb-4">
                Dejá tu Testimonio 💖
            </h1>
            <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto leading-relaxed">
                Si lograste reencontrarte con tu mascota, tu historia puede ser el motor de esperanza que alguien necesita.
                Y si todavía estás en búsqueda, compartir tu testimonio también es una forma poderosa de pedir ayuda.
            </p>
        </div>

        <!-- Form Card -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl overflow-hidden">
            <form id="testimonialForm" method="POST" action="{{ route('testimonials.store') }}" class="p-8 md:p-12">
                @csrf

                @include('_validation-errors')

                <!-- Section 1: Información Personal -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                        <span class="bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 rounded-full w-8 h-8 flex items-center justify-center mr-3 text-sm font-bold">1</span>
                        Información Personal
                    </h2>
                    <div class="space-y-6">
                        <div>
                            <label for="person_name" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Tu nombre <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="person_name"
                                name="person_name"
                                value="{{ old('person_name') }}"
                                required
                                class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-pink-500 dark:bg-gray-700 dark:text-gray-100 transition"
                                placeholder="Ej: María González"
                            />
                        </div>

                        <div>
                            <label for="pet_name" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Nombre de la mascota <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="pet_name"
                                name="pet_name"
                                value="{{ old('pet_name') }}"
                                required
                                class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-pink-500 dark:bg-gray-700 dark:text-gray-100 transition"
                                placeholder="Ej: Luna"
                            />
                        </div>

                        <div>
                            <label for="case_number" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Número de Caso MMN
                                <span class="text-gray-500 font-normal">(opcional)</span>
                            </label>
                            <input
                                type="text"
                                id="case_number"
                                name="case_number"
                                value="{{ old('case_number') }}"
                                class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-pink-500 dark:bg-gray-700 dark:text-gray-100 transition"
                                placeholder="Ej: 12345"
                            />
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Si tu mascota tiene un caso registrado en Misión Mascota
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Calificación -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                        <span class="bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 rounded-full w-8 h-8 flex items-center justify-center mr-3 text-sm font-bold">2</span>
                        Calificación
                    </h2>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">
                            ¿Cómo calificarías tu experiencia?
                        </label>
                        <div class="grid grid-cols-5 gap-3">
                            @for($i = 5; $i >= 1; $i--)
                                <label class="rating-option cursor-pointer">
                                    <input type="radio" name="rating" value="{{ $i }}" class="sr-only" {{ old('rating') == $i ? 'checked' : '' }}>
                                    <div class="rating-card border-2 border-gray-300 dark:border-gray-600 rounded-xl p-4 text-center hover:border-pink-500 dark:hover:border-pink-400 transition flex flex-col items-center justify-center h-24">
                                        <div class="text-3xl mb-1">{!! str_repeat('❤️', $i) !!}</div>
                                        <div class="text-xs text-gray-600 dark:text-gray-400 font-medium">{{ $i }} {{ $i === 1 ? 'corazón' : 'corazones' }}</div>
                                    </div>
                                </label>
                            @endfor
                        </div>
                    </div>
                </div>

                <!-- Section 3: Tu Historia -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                        <span class="bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 rounded-full w-8 h-8 flex items-center justify-center mr-3 text-sm font-bold">3</span>
                        Tu Historia
                    </h2>
                    <div class="space-y-6">
                        <div>
                            <label for="public_message" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Mensaje público <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="public_message"
                                name="public_message"
                                required
                                rows="6"
                                class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-pink-500 dark:bg-gray-700 dark:text-gray-100 transition resize-none"
                                placeholder="Contanos tu historia... ¿Cómo fue la experiencia? ¿Qué significó para vos?"
                            >{{ old('public_message') }}</textarea>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                💡 Podés agradecer, contar tu experiencia o incluso compartir tu caso para que más personas lo conozcan y ayuden a difundirlo.
                            </p>
                            <div class="mt-2 flex items-center text-xs text-gray-500 dark:text-gray-400">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span id="char-count">0 caracteres</span>
                            </div>
                        </div>

                        <div>
                            <label for="private_message" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Mensaje privado para el equipo
                                <span class="text-gray-500 font-normal">(opcional)</span>
                            </label>
                            <textarea
                                id="private_message"
                                name="private_message"
                                rows="4"
                                class="w-full px-4 py-3 border-2 border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-pink-500 dark:bg-gray-700 dark:text-gray-100 transition resize-none"
                                placeholder="Dejanos ideas, sugerencias o cualquier aporte privado..."
                            >{{ old('private_message') }}</textarea>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                🔒 Este mensaje solo lo leerá el equipo de Misión Mascota
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Consentimiento -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center">
                        <span class="bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 rounded-full w-8 h-8 flex items-center justify-center mr-3 text-sm font-bold">4</span>
                        Autorización
                    </h2>
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-6">
                        <label class="flex items-start cursor-pointer">
                            <input
                                type="checkbox"
                                name="consent"
                                value="1"
                                required
                                class="mt-1 h-5 w-5 text-pink-600 border-gray-300 dark:border-gray-600 rounded focus:ring-pink-500"
                            />
                            <span class="ml-3 text-gray-700 dark:text-gray-300 leading-relaxed">
                                <strong>Autorizo a publicar este testimonio en la web de Misión Mascota.</strong>
                                <br>
                                <span class="text-sm text-gray-600 dark:text-gray-400">
                                    Tu testimonio será visible públicamente y podrá inspirar a otras personas que están pasando por situaciones similares.
                                </span>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- ReCAPTCHA -->
                @include('_recaptcha')

                <!-- Submit Button -->
                <div class="mt-10 pt-8 border-t-2 border-gray-200 dark:border-gray-700">
                    <button
                        type="submit"
                        id="submit-btn"
                        class="w-full bg-gradient-to-r from-pink-500 to-pink-600 hover:from-pink-600 hover:to-pink-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 flex items-center justify-center text-lg disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        <span id="submit-text">Enviar Testimonio</span>
                        <svg id="submit-spinner" class="hidden animate-spin ml-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>

                    <p class="mt-4 text-center text-sm text-gray-500 dark:text-gray-400">
                        Tu testimonio será revisado por nuestro equipo antes de ser publicado
                    </p>
                </div>
            </form>
        </div>

        <!-- Info Cards -->
        <div class="mt-12 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg text-center">
                <div class="text-4xl mb-3">✨</div>
                <h3 class="font-bold text-gray-900 dark:text-gray-100 mb-2">Inspirá a otros</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">Tu historia puede dar esperanza a quienes siguen buscando</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg text-center">
                <div class="text-4xl mb-3">🙏</div>
                <h3 class="font-bold text-gray-900 dark:text-gray-100 mb-2">Agradecé</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">Reconocé a quienes te ayudaron en tu búsqueda</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg text-center">
                <div class="text-4xl mb-3">📢</div>
                <h3 class="font-bold text-gray-900 dark:text-gray-100 mb-2">Difundí</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">Compartí tu caso para que más personas lo conozcan</p>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('testimonialForm');
    const progressBar = document.getElementById('progress-bar');
    const progressText = document.getElementById('progress-text');
    const submitBtn = document.getElementById('submit-btn');
    const submitText = document.getElementById('submit-text');
    const submitSpinner = document.getElementById('submit-spinner');
    const publicMessage = document.getElementById('public_message');
    const charCount = document.getElementById('char-count');

    // Calculate progress
    function updateProgress() {
        const requiredFields = form.querySelectorAll('[required]');
        let filledFields = 0;

        requiredFields.forEach(field => {
            if (field.type === 'checkbox') {
                if (field.checked) filledFields++;
            } else if (field.value.trim() !== '') {
                filledFields++;
            }
        });

        const progress = Math.round((filledFields / requiredFields.length) * 100);
        progressBar.style.width = progress + '%';
        progressText.textContent = progress + '%';
    }

    // Character counter
    if (publicMessage && charCount) {
        publicMessage.addEventListener('input', function() {
            charCount.textContent = this.value.length + ' caracteres';
        });
    }

    // Rating selection visual feedback
    const ratingInputs = document.querySelectorAll('input[name="rating"]');
    ratingInputs.forEach(input => {
        input.addEventListener('change', function() {
            document.querySelectorAll('.rating-card').forEach(card => {
                card.classList.remove('border-pink-500', 'bg-pink-50', 'dark:bg-pink-900/20');
                card.classList.add('border-gray-300', 'dark:border-gray-600');
            });

            if (this.checked) {
                const card = this.closest('.rating-option').querySelector('.rating-card');
                card.classList.remove('border-gray-300', 'dark:border-gray-600');
                card.classList.add('border-pink-500', 'bg-pink-50', 'dark:bg-pink-900/20');
            }
        });

        // Initialize selected state
        if (input.checked) {
            const card = input.closest('.rating-option').querySelector('.rating-card');
            card.classList.add('border-pink-500', 'bg-pink-50', 'dark:bg-pink-900/20');
        }
    });

    // Update progress on field changes
    form.addEventListener('input', updateProgress);
    form.addEventListener('change', updateProgress);

    // Initial progress calculation
    updateProgress();

    // Form submission
    form.addEventListener('submit', function(e) {
        submitBtn.disabled = true;
        submitText.textContent = 'Enviando...';
        submitSpinner.classList.remove('hidden');
    });
});
</script>
@endpush
@endsection
