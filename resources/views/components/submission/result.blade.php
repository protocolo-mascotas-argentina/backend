@props([
    'formSubmission',
    'accent' => 'secondary',
    'ctaLabel' => 'Ver Publicación de Mascota',
])

{{-- Safelist accent tokens used through the `$accent` prop.
     The accent only ever paints backgrounds, badges and buttons: as text it sits on
     its own /10 tint, where warning drops to 2.75:1 in light and secondary to 2.96:1
     in dark. Copy stays on base-content so both themes clear WCAG AA. --}}
{{-- bg-secondary/10 dui-btn-secondary dui-progress-secondary dui-badge-secondary --}}
{{-- bg-warning/10 dui-btn-warning dui-progress-warning dui-badge-warning --}}

@once
    @push('head')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;800&display=swap" rel="stylesheet">
        <style @cspNonce>
            .mmn-number { font-family: 'Outfit', system-ui, sans-serif; font-variant-numeric: tabular-nums; }
            @keyframes mmPulseRing {
                0%, 100% { transform: scale(0.96); opacity: 0.75; }
                50% { transform: scale(1.04); opacity: 1; }
            }
            @keyframes mmFadeInUp {
                from { opacity: 0; transform: translateY(12px); }
                to { opacity: 1; transform: translateY(0); }
            }
            @keyframes mmScaleReveal {
                from { opacity: 0; transform: scale(0.92); }
                to { opacity: 1; transform: scale(1); }
            }
            .mm-pulse-ring { animation: mmPulseRing 2.5s infinite ease-in-out; }
            .mm-fade-in-up { animation: mmFadeInUp 0.5s ease-out both; }
            .mm-scale-reveal { animation: mmScaleReveal 0.4s ease-out both; }
            @media (prefers-reduced-motion: reduce) {
                .mm-pulse-ring, .mm-fade-in-up, .mm-scale-reveal { animation: none; }
            }
        </style>
    @endpush
@endonce

<main class="bg-base-200 px-4 pb-10 pt-4 text-base-content sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto max-w-xl"
         x-data="submissionResult({
             formSubmissionId: '{{ $formSubmission->id }}',
             statusUrl: '{{ url('/api/submissions/check-status/'.$formSubmission->id) }}',
         })">

        {{-- Processing --}}
        <div x-show="state === 'processing'" x-transition:leave.duration.300ms
             class="flex min-h-[65vh] flex-col items-center justify-center px-4 text-center">
            <div class="mm-pulse-ring mb-8 rounded-full bg-{{ $accent }}/10 p-3">
                <img src="{{ $formSubmission->getThumbnailURL() }}" alt=""
                     class="h-24 w-24 rounded-full bg-base-300 object-cover sm:h-28 sm:w-28">
            </div>
            <span class="dui-badge dui-badge-{{ $accent }} dui-badge-lg mb-4 font-semibold uppercase tracking-wide">En proceso</span>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">¡Aviso recibido!</h1>
            <p class="mt-2 max-w-xs text-base text-base-content/70">Estamos generando tu número de caso MMN…</p>
            <p class="mt-3 max-w-xs text-sm text-base-content/70">Se publica sin cargo apenas termine de procesarse. No tenés que pagar nada.</p>
            <progress class="dui-progress dui-progress-{{ $accent }} mt-8 w-56"></progress>
            <p class="mt-3 text-sm text-base-content/60">
                <span x-text="elapsedLabel"></span> · no cierres esta pantalla
            </p>
        </div>

        {{-- Taking longer than expected --}}
        <div x-show="state === 'delayed'" x-transition:enter.duration.300ms x-cloak
             class="flex min-h-[65vh] flex-col items-center justify-center px-4 text-center">
            <div class="mb-8 rounded-full bg-base-300 p-3">
                <img src="{{ $formSubmission->getThumbnailURL() }}" alt=""
                     class="h-24 w-24 rounded-full bg-base-300 object-cover sm:h-28 sm:w-28">
            </div>
            <span class="dui-badge dui-badge-warning dui-badge-lg mb-4 font-semibold uppercase tracking-wide">Demora detectada</span>
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Tu solicitud está tardando más de lo esperado</h1>
            <p class="mt-2 mb-3 max-w-sm text-base text-base-content/70">
                No te preocupes, seguimos procesándola en segundo plano. Podés volver más tarde con tu código de seguimiento.
            </p>
            <p class="mb-8 max-w-sm text-sm font-semibold text-base-content/80">
                No es un tema de pago: tu aviso no requiere pago.
            </p>

            <x-submission.copy-field label="Código de Seguimiento" value="{{ $formSubmission->event_id }}" class="mb-6 w-full max-w-sm" />

            <button type="button" @click="retry()" class="dui-btn dui-btn-outline dui-btn-sm mb-8 gap-2">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356m-.001 10.036A8.25 8.25 0 1 1 5.985 9.35" /></svg>
                Reintentar ahora
            </button>

            <x-widgets.whatsapp-channel heading="¿Necesitás ayuda?" text="Contactanos por WhatsApp" />
        </div>

        {{-- Ready --}}
        <div x-show="state === 'ready'" x-cloak>
            <div class="mm-fade-in-up flex flex-col items-center justify-center pb-2 pt-6 text-center">
                <div class="mb-5 rounded-full bg-{{ $accent }}/10 p-2">
                    <img src="{{ $formSubmission->getThumbnailURL() }}" alt=""
                         class="h-20 w-20 rounded-full bg-base-300 object-cover sm:h-24 sm:w-24">
                </div>
                <span class="dui-badge dui-badge-{{ $accent }} dui-badge-lg mb-3 font-semibold uppercase tracking-wide">Listo</span>
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">¡Aviso recibido!</h1>
            </div>

            <section class="mm-fade-in-up mt-5 flex flex-col gap-4">

                {{-- Case number --}}
                <div class="dui-card bg-{{ $accent }}/10 px-6 py-6">
                    <p class="text-center text-xs font-semibold uppercase tracking-widest text-base-content/70">Tu número de caso</p>
                    <div class="mm-scale-reveal mt-3 text-center">
                        <button type="button" @click="copy(caseNumber, 'mmn')"
                                class="dui-btn h-auto min-h-0 gap-2 border-0 bg-base-100 px-8 py-4 shadow-sm hover:bg-base-100">
                            <span class="mmn-number text-4xl font-extrabold text-base-content sm:text-5xl" x-text="caseNumber"></span>
                            <svg x-show="copied !== 'mmn'" class="h-5 w-5 text-base-content/50" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" /></svg>
                            <svg x-show="copied === 'mmn'" x-cloak class="h-5 w-5 text-success" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        </button>
                    </div>
                    <div class="mt-5 flex flex-col gap-3 text-sm leading-relaxed">
                        <p class="text-base-content/80">Tu <strong>MMN</strong> es el número de caso <strong>único a nivel nacional</strong>. Identifica la ficha maestra de la mascota, donde podés mantener todos los datos completos y actualizados en todo momento.</p>
                        <p class="text-base-content/70">Incluilo en tus publicaciones en redes sociales, carteles y folletos. Compartilo con las agrupaciones y grupos de búsqueda con los que estés en contacto para que cualquier persona pueda acceder a la ficha completa de forma directa.</p>
                    </div>
                </div>

                {{-- Primary action --}}
                <a :href="petUrl" class="dui-btn dui-btn-{{ $accent }} dui-btn-block h-auto min-h-0 rounded-2xl py-5 text-xl font-semibold">
                    {{ $ctaLabel }}
                </a>

                {{ $afterCta ?? '' }}

                {{-- Share --}}
                <div class="dui-card gap-3 bg-base-100 px-5 py-4">
                    <p class="text-center text-sm font-medium text-base-content/70">Compartí este enlace en las redes</p>
                    <p class="break-all text-center font-mono text-sm font-semibold text-base-content" x-text="petUrl"></p>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button type="button" @click="copy(petUrl, 'url')" class="dui-btn dui-btn-outline dui-btn-sm flex-1 gap-2">
                            <span x-show="copied !== 'url'">Copiar enlace</span>
                            <span x-show="copied === 'url'" x-cloak class="font-semibold text-base-content">¡Copiado!</span>
                        </button>
                        <button type="button" @click="share()" class="dui-btn dui-btn-{{ $accent }} dui-btn-sm flex-1 gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z" /></svg>
                            Compartir
                        </button>
                    </div>
                </div>

                {{ $slot }}

                {{-- Reference metadata --}}
                <div class="flex flex-col gap-3 pb-2 pt-2 sm:flex-row sm:gap-4">
                    <x-submission.copy-field label="Seguimiento" value="{{ $formSubmission->event_id }}" class="flex-1" />
                    <x-submission.copy-field label="Solicitud" value="{{ $formSubmission->id }}" class="flex-1" />
                </div>

                {{ $footer ?? '' }}

            </section>
        </div>

    </div>
</main>

@once
    @push('scripts')
        <script @cspNonce>
            document.addEventListener('alpine:init', () => {
                Alpine.data('submissionResult', ({ formSubmissionId, statusUrl }) => ({
                    state: 'processing',
                    petId: null,
                    petUrl: null,
                    copied: null,
                    elapsed: 0,
                    delayAfterMs: 120000,
                    formSubmissionId,
                    statusUrl,

                    init() {
                        setInterval(() => { this.elapsed += 1; }, 1000);
                        this.poll();
                    },

                    get caseNumber() {
                        return this.petId === null ? 'MMN' : `MMN ${this.petId}`;
                    },

                    get elapsedLabel() {
                        if (this.elapsed < 60) {
                            return `${this.elapsed}s`;
                        }
                        return `${Math.floor(this.elapsed / 60)} min ${this.elapsed % 60}s`;
                    },

                    /** Poll fast at first so a warm queue feels instant, then back off. */
                    get pollDelay() {
                        if (this.elapsed < 15) { return 1500; }
                        if (this.elapsed < 60) { return 3000; }
                        return 5000;
                    },

                    poll() {
                        fetch(this.statusUrl, { headers: { Accept: 'application/json' } })
                            .then((response) => response.json())
                            .then((data) => {
                                if (data.status === 'ready') {
                                    this.petId = data.pet_id;
                                    this.petUrl = data.pet_url;
                                    this.state = 'ready';
                                    return;
                                }
                                if (this.elapsed * 1000 > this.delayAfterMs) {
                                    this.state = 'delayed';
                                }
                                setTimeout(() => this.poll(), this.pollDelay);
                            })
                            .catch(() => setTimeout(() => this.poll(), this.pollDelay));
                    },

                    retry() {
                        this.state = 'processing';
                        this.elapsed = 0;
                        this.poll();
                    },

                    copy(text, key) {
                        const done = () => {
                            this.copied = key;
                            setTimeout(() => { this.copied = null; }, 2000);
                        };

                        if (navigator.clipboard) {
                            navigator.clipboard.writeText(text).then(done).catch(() => {});
                            return;
                        }

                        const field = document.createElement('textarea');
                        field.value = text;
                        document.body.appendChild(field);
                        field.select();
                        document.execCommand('copy');
                        document.body.removeChild(field);
                        done();
                    },

                    share() {
                        const payload = {
                            title: `Misión Mascota · ${this.caseNumber}`,
                            text: `Ayudanos a difundir el caso ${this.caseNumber} de Misión Mascota.`,
                            url: this.petUrl,
                        };

                        if (navigator.share) {
                            navigator.share(payload).catch(() => {});
                            return;
                        }

                        window.open(`https://wa.me/?text=${encodeURIComponent(`${payload.text} ${payload.url}`)}`, '_blank', 'noopener');
                    },
                }));
            });
        </script>
    @endpush
@endonce
