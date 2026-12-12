@extends('layouts.landing')

@section('title', 'Publicar una mascota reencontrada')

@push('head')

<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>

<style @cspNonce>
[x-cloak] { display: none !important; }

.is-invalid { border-color: #dc3545 !important; }

.invalid-feedback {
    color: #dc3545;
    font-size: 0.875em;
    margin-top: 0.25rem;
}

@keyframes rp-float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
}
.rp-medallion { animation: rp-float 4s ease-in-out infinite; }

@keyframes rp-pop {
    0% { transform: scale(0.9); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}
.rp-pop { animation: rp-pop .4s cubic-bezier(.22,1,.36,1) both; }
</style>
@endpush

@section('content')

@include('landing.header')

<div class="min-h-screen bg-gradient-to-b from-pink-50 via-white to-indigo-50/40 dark:from-gray-900 dark:via-gray-900 dark:to-gray-950 py-8 px-4">
<form id="reunitedPetForm" method="post" action="{{ route('pet.action.reunited.store', $petId) }}" enctype="multipart/form-data"
      x-data="reunionWizard({ steps: @js($steps), source: '{{ old('source') }}' })"
      x-on:goto-step.window="go($event.detail)"
      class="mx-auto w-full max-w-xl">
@csrf
<input type="hidden" name="event_id" value="{{ old('event_id', $eventId) }}" />
<input type="hidden" name="pet_species" value="{{ $species }}" />

<div class="rounded-3xl bg-white dark:bg-gray-800 shadow-xl shadow-pink-100/50 dark:shadow-black/30 ring-1 ring-gray-100 dark:ring-gray-700 overflow-hidden">

    {{-- Progress --}}
    <div class="px-6 pt-6" x-show="current !== 'welcome'" x-cloak>
        <div class="flex items-center justify-between text-xs font-semibold text-gray-400 dark:text-gray-500">
            <span x-text="'Paso ' + stepNumber + ' de ' + (total - 1)"></span>
            <span x-text="progress + '%'"></span>
        </div>
        <div class="mt-2 h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-pink-500 to-indigo-500 transition-all duration-500 ease-out" :style="'width:' + progress + '%'"></div>
        </div>
    </div>

    <div class="p-6 sm:p-8">

        {{-- ══════════ WELCOME ══════════ --}}
        <section data-step="welcome" x-show="current === 'welcome'" x-transition.opacity.duration.400ms class="text-center">
            @if($postImage)
            <img alt="Foto de {{ $pet->name }}" src="{{ $postImage }}"
                 class="rp-medallion mx-auto h-32 w-32 rounded-full object-cover ring-4 ring-white dark:ring-gray-700 shadow-lg">
            @endif
            <p class="mt-6 text-sm font-semibold uppercase tracking-widest text-indigo-500 dark:text-indigo-400">Un final feliz 🐾</p>
            <h1 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-tight text-gray-900 dark:text-white">
                {{ $pet->name }} volvió a casa
            </h1>
            <p class="mt-4 text-base leading-7 text-gray-500 dark:text-gray-300">
                Qué alegría. Contanos cómo fue en unos pocos pasos y cerramos la publicación con éxito. Te lleva un minuto.
            </p>
            <p class="mt-3 text-xs text-gray-400 dark:text-gray-500">🔒 Tus datos personales no se publican.</p>
            <button type="button" @click="next()"
                    class="mt-8 w-full rounded-2xl bg-gradient-to-r from-pink-600 to-pink-500 px-6 py-4 text-lg font-bold text-white shadow-lg shadow-pink-200 dark:shadow-none hover:from-pink-700 hover:to-pink-600 focus:outline-none focus:ring-4 focus:ring-pink-200 transition active:scale-95">
                Sí, ¡volvió a casa! 🎉
            </button>
        </section>

        @guest
        {{-- ══════════ CONTACT ══════════ --}}
        <section data-step="contact" x-show="current === 'contact'" x-transition.opacity.duration.400ms>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Tus datos de contacto</h2>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Solo para confirmar información o avisarte novedades. No se publican.</p>
            <div class="mt-6">
                <x-privacy-level-selector />
                <x-input id="contact_name" label="Tu Nombre Completo" name="contact_name" placeholder="Tu Nombre Completo" />
                <x-input id="contact_phone" label="Teléfono" name="contact_phone" placeholder="Teléfono" />
                <x-input id="contact_phone_confirmation" label="Confirmar Teléfono" name="contact_phone_confirmation" placeholder="Volvé a escribir tu teléfono" />
                <x-input id="contact_email" label="Email" name="contact_email" placeholder="Email" />
                <x-input id="contact_email_confirmation" label="Confirmá tu Email" name="contact_email_confirmation" placeholder="Volvé a escribir tu Email" />
            </div>
        </section>
        @endguest

        {{-- ══════════ STORY + SOURCE ══════════ --}}
        <section data-step="story" x-show="current === 'story'" x-transition.opacity.duration.400ms>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">¿Cómo fue el reencuentro?</h2>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                💙 Tu historia nos ayuda a <span class="font-semibold text-gray-700 dark:text-gray-200">mejorar las búsquedas</span> de otras familias.
            </p>

            <div class="mt-6">
                <x-textarea id="story" name="story" label="Historia del reencuentro" required
                    placeholder="¿Cómo llegó la información sobre su paradero? ¿En qué estado se encontraba?" />
            </div>

            <p class="mt-2 mb-3 text-sm font-semibold text-gray-900 dark:text-gray-100">¿Cómo te enteraste de dónde estaba?</p>
            <div class="grid grid-cols-2 gap-2">
                @foreach($sources as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="source" value="{{ $value }}" x-model="source" class="peer sr-only" {{ old('source') == $value ? 'checked' : '' }}>
                    <span class="flex h-full items-center rounded-xl border-2 border-gray-200 dark:border-gray-600 px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 transition
                                 peer-checked:border-pink-500 peer-checked:bg-pink-50 dark:peer-checked:bg-pink-900/20 peer-checked:text-pink-700 dark:peer-checked:text-pink-300 peer-checked:font-semibold hover:border-gray-300">
                        {{ $label }}
                    </span>
                </label>
                @endforeach
            </div>

            <div x-show="source !== ''" x-cloak class="mt-4">
                <x-textarea id="source_detail" name="source_detail" label="Contanos un poco más (opcional)"
                    placeholder="Ej: lo vio un vecino y reconoció el cartel…" />
            </div>
        </section>

        {{-- ══════════ DATE ══════════ --}}
        <section data-step="date" x-show="current === 'date'" x-transition.opacity.duration.400ms>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">¿Cuándo se reencontró?</h2>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">La fecha del feliz reencuentro.</p>
            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-input id="day" label="Día" name="day" placeholder="Día" />
                <x-select id="month" label="Mes" name="month" required>
                    <option value="" {{ old('month', date('n')) == '' ? 'selected' : '' }}></option>
                    <option value="1" {{ old('month', date('n')) == '1' ? 'selected' : '' }}>Enero</option>
                    <option value="2" {{ old('month', date('n')) == '2' ? 'selected' : '' }}>Febrero</option>
                    <option value="3" {{ old('month', date('n')) == '3' ? 'selected' : '' }}>Marzo</option>
                    <option value="4" {{ old('month', date('n')) == '4' ? 'selected' : '' }}>Abril</option>
                    <option value="5" {{ old('month', date('n')) == '5' ? 'selected' : '' }}>Mayo</option>
                    <option value="6" {{ old('month', date('n')) == '6' ? 'selected' : '' }}>Junio</option>
                    <option value="7" {{ old('month', date('n')) == '7' ? 'selected' : '' }}>Julio</option>
                    <option value="8" {{ old('month', date('n')) == '8' ? 'selected' : '' }}>Agosto</option>
                    <option value="9" {{ old('month', date('n')) == '9' ? 'selected' : '' }}>Septiembre</option>
                    <option value="10" {{ old('month', date('n')) == '10' ? 'selected' : '' }}>Octubre</option>
                    <option value="11" {{ old('month', date('n')) == '11' ? 'selected' : '' }}>Noviembre</option>
                    <option value="12" {{ old('month', date('n')) == '12' ? 'selected' : '' }}>Diciembre</option>
                </x-select>
                <x-input id="year" label="Año" name="year" placeholder="Año" default="{{ date('Y') }}" />
            </div>
        </section>

        {{-- ══════════ OPTIONAL EXTRAS ══════════ --}}
        <section data-step="extras" x-show="current === 'extras'" x-transition.opacity.duration.400ms x-data="{ showThanks: {{ old('acknowledgements') ? 'true' : 'false' }}, showTestimonial: {{ old('testimonial') ? 'true' : 'false' }}, showLinks: {{ old('links') ? 'true' : 'false' }} }">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">¿Querés agregar algo más?</h2>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Todo esto es opcional. Sumá lo que quieras.</p>

            <div class="mt-6 flex flex-col gap-3">

                {{-- Thanks --}}
                <button type="button" x-show="!showThanks" @click="showThanks = true"
                        class="flex items-center gap-3 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-600 px-4 py-4 text-left hover:border-pink-300 hover:bg-pink-50/40 dark:hover:bg-pink-900/10 transition">
                    <span class="text-2xl">🙏</span>
                    <span>
                        <span class="block font-semibold text-gray-800 dark:text-gray-100">Agradecer a alguien</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Vecinos, refugios, veterinarias, voluntarios…</span>
                    </span>
                </button>
                <div x-show="showThanks" x-cloak class="rp-pop rounded-2xl bg-gray-50 dark:bg-gray-700/40 p-4">
                    <x-textarea id="acknowledgements" name="acknowledgements" label="Agradecimientos" placeholder="Gracias a…" />
                </div>

                {{-- Testimonial --}}
                <button type="button" x-show="!showTestimonial" @click="showTestimonial = true"
                        class="flex items-center gap-3 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-600 px-4 py-4 text-left hover:border-pink-300 hover:bg-pink-50/40 dark:hover:bg-pink-900/10 transition">
                    <span class="text-2xl">💌</span>
                    <span>
                        <span class="block font-semibold text-gray-800 dark:text-gray-100">Dejar un testimonio</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Tus palabras dan fe a otras familias que aún buscan</span>
                    </span>
                </button>
                <div x-show="showTestimonial" x-cloak class="rp-pop rounded-2xl bg-pink-50/60 dark:bg-pink-900/10 ring-1 ring-pink-100 dark:ring-pink-900/40 p-4">
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">💌 Tus palabras ayudan a que otras familias mantengan la fe y sigan buscando.</p>
                    <x-textarea id="testimonial" name="testimonial" label="Tu testimonio" placeholder="Un mensaje para las familias que todavía buscan…" />
                    <x-input id="testimonial_author" name="testimonial_author" label="Nombre para mostrar (opcional)" placeholder="Ej: Familia Pérez" />
                    <label for="testimonial_consent" class="flex items-start gap-3 mt-2 cursor-pointer">
                        <input type="checkbox" id="testimonial_consent" name="testimonial_consent" value="1" {{ old('testimonial_consent', true) ? 'checked' : '' }}
                               class="mt-1 h-5 w-5 rounded border-gray-300 text-pink-600 focus:ring-pink-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Autorizo a Misión Mascota a publicar mi testimonio para inspirar a otras familias.</span>
                    </label>
                </div>

                {{-- Links --}}
                <button type="button" x-show="!showLinks" @click="showLinks = true"
                        class="flex items-center gap-3 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-600 px-4 py-4 text-left hover:border-pink-300 hover:bg-pink-50/40 dark:hover:bg-pink-900/10 transition">
                    <span class="text-2xl">🔗</span>
                    <span>
                        <span class="block font-semibold text-gray-800 dark:text-gray-100">Agregar enlaces</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Publicaciones o notas que documenten el reencuentro</span>
                    </span>
                </button>
                <div x-show="showLinks" x-cloak class="rp-pop rounded-2xl bg-gray-50 dark:bg-gray-700/40 p-4">
                    <x-textarea id="links" name="links" label="Enlaces" placeholder="https://… (uno por renglón)" />
                </div>

            </div>
        </section>

        {{-- ══════════ REVIEW ══════════ --}}
        <section data-step="review" x-show="current === 'review'" x-transition.opacity.duration.400ms>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Ya casi 🎉</h2>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                Estás por reportar a <span class="font-semibold text-pink-600">{{ $pet->name }}</span> como reencontrada. Tu publicación será revisada por colaboradores.
            </p>

            <div class="mt-4">
                @include('_user-auth-reminder')
            </div>

            @include('_recaptcha')

            <div id="validationErrors" class="hidden text-red-500 text-sm mt-3"></div>
        </section>

        {{-- ══════════ NAV ══════════ --}}
        <div class="mt-8 flex items-center gap-3" x-show="current !== 'welcome'" x-cloak>
            <button type="button" @click="back()"
                    class="rounded-2xl px-5 py-3 font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                ← Atrás
            </button>
            <button type="button" @click="next()" x-show="current !== 'review'"
                    class="ml-auto rounded-2xl bg-gray-900 dark:bg-white px-8 py-3 font-bold text-white dark:text-gray-900 hover:bg-gray-800 dark:hover:bg-gray-100 focus:outline-none focus:ring-4 focus:ring-gray-300 transition active:scale-95">
                Seguir →
            </button>
            <button id="submitForm" type="submit" x-show="current === 'review'"
                    class="ml-auto inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-pink-600 to-pink-500 px-8 py-3 text-lg font-bold text-white shadow-lg shadow-pink-200 dark:shadow-none hover:from-pink-700 hover:to-pink-600 focus:outline-none focus:ring-4 focus:ring-pink-200 transition active:scale-95">
                <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                </svg>
                Reportar
            </button>
        </div>

    </div>
</div>
</form>
</div>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('alpine:init', () => {
    Alpine.data('reunionWizard', (config) => ({
        steps: config.steps,
        source: config.source || '',
        index: 0,

        get total() { return this.steps.length; },
        get current() { return this.steps[this.index]; },
        get stepNumber() { return this.index; },
        get progress() { return Math.round((this.index / (this.total - 1)) * 100); },

        go(id) {
            const i = this.steps.indexOf(id);
            if (i >= 0) { this.index = i; this.scrollTop(); }
        },
        next() {
            if (!this.validateStep()) { return; }
            if (this.index < this.total - 1) { this.index++; this.scrollTop(); }
        },
        back() {
            if (this.index > 0) { this.index--; this.scrollTop(); }
        },
        scrollTop() {
            this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        markInvalid(el, msg) {
            el.classList.add('is-invalid');
            if (el.parentNode.querySelector('.invalid-feedback')) { return; }
            const m = document.createElement('div');
            m.className = 'invalid-feedback';
            m.textContent = msg;
            el.parentNode.appendChild(m);
        },
        clearInvalid(scope) {
            scope.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            scope.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
        },
        validateStep() {
            const scope = this.$root.querySelector(`[data-step="${this.current}"]`);
            if (!scope) { return true; }
            this.clearInvalid(scope);
            let ok = true;

            if (this.current === 'contact') {
                const name = scope.querySelector('#contact_name');
                const phone = scope.querySelector('#contact_phone');
                const email = scope.querySelector('#contact_email');
                if (name && name.value.trim().length < 3) { this.markInvalid(name, 'Ingresá tu nombre.'); ok = false; }
                if (phone && email && !phone.value.trim() && !email.value.trim()) {
                    this.markInvalid(phone, 'Dejanos un teléfono o un email.');
                    ok = false;
                }
            }

            if (this.current === 'story') {
                const story = scope.querySelector('#story');
                if (story && story.value.trim().length < 60) {
                    this.markInvalid(story, 'Contanos un poco más (mínimo 60 caracteres).');
                    ok = false;
                }
            }

            if (this.current === 'date') {
                ['#day', '#month', '#year'].forEach(sel => {
                    const f = scope.querySelector(sel);
                    if (f && !f.value) { this.markInvalid(f, 'Completá este campo.'); ok = false; }
                });
            }

            return ok;
        },
    }));
});

document.addEventListener('DOMContentLoaded', function() {
    const submitBtn = document.getElementById('submitForm');
    if (!submitBtn) { return; }

    function launchConfetti() {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

        const canvas = document.createElement('canvas');
        canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:100000';
        document.body.appendChild(canvas);

        const ctx = canvas.getContext('2d');
        const dpr = window.devicePixelRatio || 1;
        const resize = () => {
            canvas.width = window.innerWidth * dpr;
            canvas.height = window.innerHeight * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        };
        resize();
        window.addEventListener('resize', resize);

        const W = () => window.innerWidth;
        const colors = ['#ec4899', '#f472b6', '#6366f1', '#818cf8', '#f59e0b', '#34d399', '#ffffff'];
        const particles = [];
        const now = () => performance.now();

        function burst(originX) {
            for (let i = 0; i < 90; i++) {
                const angle = Math.random() * Math.PI * 2;
                const speed = 4 + Math.random() * 8;
                particles.push({
                    x: originX,
                    y: window.innerHeight * 0.35,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed - 6,
                    size: 6 + Math.random() * 8,
                    color: colors[(Math.random() * colors.length) | 0],
                    rot: Math.random() * Math.PI,
                    vrot: (Math.random() - 0.5) * 0.35,
                    life: 0,
                    ttl: 2200 + Math.random() * 800,
                });
            }
        }

        burst(W() * 0.2);
        burst(W() * 0.5);
        burst(W() * 0.8);

        const start = now();
        let last = start;

        function frame() {
            const t = now();
            const dt = Math.min((t - last) / 16.67, 3);
            last = t;
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            for (const p of particles) {
                p.life += 16.67 * dt;
                p.vy += 0.22 * dt;      // gravity
                p.vx *= 0.99;
                p.x += p.vx * dt;
                p.y += p.vy * dt;
                p.rot += p.vrot * dt;

                const alpha = Math.max(0, 1 - p.life / p.ttl);
                ctx.save();
                ctx.globalAlpha = alpha;
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rot);
                ctx.fillStyle = p.color;
                ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.6);
                ctx.restore();
            }

            if (t - start < 3000) {
                requestAnimationFrame(frame);
            } else {
                window.removeEventListener('resize', resize);
                canvas.remove();
            }
        }
        requestAnimationFrame(frame);
    }

    submitBtn.addEventListener('click', function(e) {
        e.preventDefault();

        const form = document.getElementById('reunitedPetForm');
        const formData = new FormData(form);
        const validationErrors = document.getElementById('validationErrors');

        validationErrors.innerHTML = '';
        validationErrors.classList.add('hidden');
        document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

        fetch('{{ route('pet.action.reunited.store', $petId) }}', {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
            },
        })
        .then(response => {
            if (!response.ok) { throw response; }
            return response.json();
        })
        .then(data => {
            launchConfetti();

            const goToRedirect = () => { if (data.redirect) { window.location.href = data.redirect; } };

            Swal.fire({
                title: '¡Bienvenido a casa! 🎉',
                text: 'Enviamos tu reporte de reencuentro con éxito.',
                icon: 'success',
                timer: 2600,
                timerProgressBar: true,
                showConfirmButton: false,
                allowOutsideClick: false,
                willClose: goToRedirect,
            });
        })
        .catch(errorResponse => {
            if (errorResponse.status === 422) {
                Swal.fire({
                    title: 'Revisá algunos datos',
                    text: 'Hay datos que necesitan revisión para poder publicar.',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
                errorResponse.json().then(payload => displayValidationErrors(payload.errors));
            } else {
                alert('Ocurrió un error. Por favor intentá de nuevo.');
            }
        });

        function displayValidationErrors(errors) {
            validationErrors.classList.remove('hidden');
            let errorsHtml = '<ul class="list-disc list-inside">';
            let firstField = null;

            Object.keys(errors).forEach(key => {
                const inputField = document.querySelector(`[name="${key}"]`);
                if (inputField) {
                    if (!firstField) { firstField = inputField; }
                    inputField.classList.add('is-invalid');
                    const errorMessage = document.createElement('div');
                    errorMessage.classList.add('invalid-feedback');
                    errorMessage.textContent = errors[key][0];
                    if (inputField.nextSibling) {
                        inputField.parentNode.insertBefore(errorMessage, inputField.nextSibling);
                    } else {
                        inputField.parentNode.appendChild(errorMessage);
                    }
                }
                errors[key].forEach(error => { errorsHtml += `<li>${error}</li>`; });
            });

            errorsHtml += '</ul>';
            validationErrors.innerHTML = errorsHtml;

            // Jump to the step holding the first errored field.
            if (firstField) {
                const section = firstField.closest('[data-step]');
                if (section) {
                    window.dispatchEvent(new CustomEvent('goto-step', { detail: section.dataset.step }));
                }
            }
        }
    });
});
</script>
@endpush
