@props(['sticky' => true])

<!-- Critical CSS to prevent FOUC -->
<style @cspNonce>
    #reportModal { display: none !important; visibility: hidden !important; opacity: 0 !important; }
    #reportModal.show { display: block !important; visibility: visible !important; opacity: 1 !important; }
    #emergencyReportBtn { opacity: 0; visibility: hidden; transform: translateY(100%); }
    #emergencyReportBtn.loaded { opacity: 1; visibility: visible; transform: translateY(0); transition: opacity 0.4s ease-out, transform 0.4s ease-out, visibility 0.4s; }
</style>

<!-- Emergency Report Button (Full Width Bottom Bar) -->
@if($sticky)
<button id="emergencyReportBtn"
        class="dui-btn dui-btn-block animate-pulse-glow [.mobile-menu-open_&]:hidden fixed bottom-0 left-0 right-0 z-50
               h-auto gap-3 rounded-none border-none border-t-4 border-t-error
               bg-gradient-to-r from-error to-primary px-6 py-5
               text-white shadow-2xl"
        aria-label="Reportar mascota">
    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
    </svg>
    <span class="text-lg uppercase tracking-wide">Reportar Mascota</span>
</button>
@endif

<!-- Modal Overlay -->
<div id="reportModal" class="fixed inset-0 z-[60]">
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm transition-opacity" id="modalBackdrop"></div>

    <!-- Modal Content -->
    <div class="relative h-full flex items-center justify-center p-4">
        <div id="modalContent" class="dui-modal-box max-h-[90vh] w-full max-w-md transform overflow-y-auto bg-base-100 p-0 shadow-2xl transition-all">

            <!-- Close Button -->
            <button id="closeModal" class="dui-btn dui-btn-sm dui-btn-circle dui-btn-ghost absolute right-4 top-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <!-- Step 1: Main Options -->
            <div id="step1" class="p-8">
                <div class="text-center mb-6">
                    <div class="mb-3 inline-flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
                        <span class="text-3xl">🆘</span>
                    </div>
                    <h2 class="text-2xl font-extrabold">
                        ¿Qué necesitas reportar?
                    </h2>

                    <p class="mx-auto mt-3 flex max-w-xs items-start gap-2 rounded-box bg-success/10 px-3 py-2 text-left text-sm leading-5">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-success" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>
                            <span class="font-semibold">Publicar es sin cargo</span> en los tres casos.
                        </span>
                    </p>
                </div>

                <div class="space-y-3">
                    <!-- Lost Pet -->
                    <button class="option-btn dui-card group w-full border-2 border-error/30 bg-error/5 p-4 text-left transition-all duration-200 hover:border-error hover:shadow-lg" data-action="lost">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-lg bg-error/15 text-2xl transition-transform group-hover:scale-110">
                                🔍
                            </div>
                            <div class="flex-1">
                                <div class="text-lg font-bold">Busco a mi mascota</div>
                                <div class="text-sm text-base-content/70">Perdí a mi perro o gato</div>
                            </div>
                            <svg class="h-5 w-5 text-base-content/40 transition-colors group-hover:text-error" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Found Pet -->
                    <button class="option-btn dui-card group w-full border-2 border-success/30 bg-success/5 p-4 text-left transition-all duration-200 hover:border-success hover:shadow-lg" data-action="found">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-lg bg-success/15 text-2xl transition-transform group-hover:scale-110">
                                🏠
                            </div>
                            <div class="flex-1">
                                <div class="text-lg font-bold">Encontré una mascota</div>
                                <div class="text-sm text-base-content/70">Tengo una mascota en mi cuidado</div>
                            </div>
                            <svg class="h-5 w-5 text-base-content/40 transition-colors group-hover:text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Quick Sighting -->
                    <a href="{{ route('quick-sighting.create') }}" class="dui-card group w-full border-2 border-primary/30 bg-primary/5 p-4 text-left transition-all duration-200 hover:border-primary hover:shadow-lg">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-lg bg-primary/15 text-2xl transition-transform group-hover:scale-110">
                                👀
                            </div>
                            <div class="flex-1">
                                <div class="text-lg font-bold">Avisté una mascota</div>
                                <div class="text-sm text-base-content/70">Vi una mascota en la calle</div>
                            </div>
                            <svg class="h-5 w-5 text-base-content/40 transition-colors group-hover:text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Step 2: Species Selection -->
            <div id="step2" class="p-8 hidden">
                <button id="backBtn" class="dui-btn dui-btn-ghost dui-btn-sm mb-4 gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span class="font-medium">Volver</span>
                </button>

                <div class="text-center mb-6">
                    <div class="mb-3 inline-flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
                        <span class="text-3xl" id="step2Emoji">🐾</span>
                    </div>
                    <h2 class="text-2xl font-extrabold" id="step2Title">
                        ¿Qué tipo de mascota?
                    </h2>

                    <p class="mt-2 text-sm text-base-content/70" id="step2FreeNote"></p>
                </div>

                <div class="space-y-3">
                    <!-- Dog -->
                    <a href="#" id="dogOption" class="dui-card group w-full border-2 border-primary/30 bg-primary/5 p-5 text-left transition-all duration-200 hover:border-primary hover:shadow-lg">
                        <div class="flex items-center gap-4">
                            <div class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-xl bg-base-100 text-3xl shadow-sm transition-transform group-hover:scale-110">
                                🐕
                            </div>
                            <div class="flex-1">
                                <div class="text-xl font-bold">Perro</div>
                                <div class="text-sm text-base-content/70" id="dogSubtext">Reportar perro</div>
                            </div>
                            <svg class="h-6 w-6 text-base-content/40 transition-colors group-hover:text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </a>

                    <!-- Cat -->
                    <a href="#" id="catOption" class="dui-card group w-full border-2 border-secondary/30 bg-secondary/5 p-5 text-left transition-all duration-200 hover:border-secondary hover:shadow-lg">
                        <div class="flex items-center gap-4">
                            <div class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-xl bg-base-100 text-3xl shadow-sm transition-transform group-hover:scale-110">
                                🐈
                            </div>
                            <div class="flex-1">
                                <div class="text-xl font-bold">Gato</div>
                                <div class="text-sm text-base-content/70" id="catSubtext">Reportar gato</div>
                            </div>
                            <svg class="h-6 w-6 text-base-content/40 transition-colors group-hover:text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>

@push('head')
<style @cspNonce>
    /* Add bottom padding to body when button is loaded to prevent content from being hidden */
    body.emergency-btn-loaded {
        padding-bottom: 72px;
    }

    /* Prevent layout shift during font loading */
    #reportModal {
        font-display: swap;
        contain: layout style paint;
    }

    /* Ensure modal is completely hidden until shown */
    #reportModal:not(.show) {
        display: none !important;
        visibility: hidden;
    }

    @keyframes pulse-glow {
        0%, 100% {
            box-shadow: 0 -4px 20px rgba(220, 38, 38, 0.5);
        }
        50% {
            box-shadow: 0 -4px 30px rgba(220, 38, 38, 0.8);
        }
    }

    .animate-pulse-glow {
        animation: pulse-glow 2s ease-in-out infinite;
    }

    #emergencyReportBtn:hover {
        animation: none;
    }

    #emergencyReportBtn:active {
        transform: scale(0.98);
    }

    /* Modal animations */
    #reportModal.show {
        display: block !important;
        visibility: visible;
        opacity: 1;
        animation: fadeIn 0.2s ease-out;
    }

    #reportModal.show #modalContent {
        animation: slideInUp 0.3s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(20px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* Hide emergency button when modal is open */
    #reportModal.show ~ #emergencyReportBtn {
        opacity: 0;
        pointer-events: none;
    }

    /* Optimize rendering performance */
    .option-btn, #modalContent {
        will-change: transform;
        backface-visibility: hidden;
    }
</style>
@endpush

@push('scripts')
<script @cspNonce>
    (function() {
        const modal = document.getElementById('reportModal');
        const modalContent = document.getElementById('modalContent');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const emergencyBtn = document.getElementById('emergencyReportBtn');
        const closeBtn = document.getElementById('closeModal');
        const step1 = document.getElementById('step1');
        const step2 = document.getElementById('step2');
        const backBtn = document.getElementById('backBtn');
        const step2Title = document.getElementById('step2Title');
        const step2Emoji = document.getElementById('step2Emoji');
        const dogOption = document.getElementById('dogOption');
        const catOption = document.getElementById('catOption');
        const dogSubtext = document.getElementById('dogSubtext');
        const catSubtext = document.getElementById('catSubtext');
        const step2FreeNote = document.getElementById('step2FreeNote');

        let currentAction = '';

        // Show button after page loads
        window.addEventListener('load', function() {
            if (!emergencyBtn) {
                return;
            }

            setTimeout(function() {
                emergencyBtn.classList.add('loaded');
                document.body.classList.add('emergency-btn-loaded');
            }, 300);
        });

        const routes = {
            lost: {
                dog: "{{ route('lost-dogs.create') }}",
                cat: "{{ route('lost-cats.create') }}"
            },
            found: {
                dog: "{{ route('found-dogs.create') }}",
                cat: "{{ route('found-cats.create') }}"
            }
        };

        function openModal() {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            showStep1();
        }

        function closeModal() {
            modal.classList.remove('show');
            document.body.style.overflow = '';
            setTimeout(() => {
                showStep1();
            }, 300);
        }

        function showStep1() {
            step1.classList.remove('hidden');
            step2.classList.add('hidden');
        }

        function showStep2(action) {
            currentAction = action;
            step1.classList.add('hidden');
            step2.classList.remove('hidden');

            if (action === 'lost') {
                step2Title.textContent = 'Busco a mi mascota';
                step2Emoji.textContent = '🔍';
                dogSubtext.textContent = 'Perdí un perro';
                catSubtext.textContent = 'Perdí un gato';
                step2FreeNote.textContent = 'Publicar sin cargo con tu cuenta gratuita (una por cuenta).';
            } else if (action === 'found') {
                step2Title.textContent = 'Encontré una mascota';
                step2Emoji.textContent = '🏠';
                dogSubtext.textContent = 'Encontré un perro';
                catSubtext.textContent = 'Encontré un gato';
                step2FreeNote.textContent = 'Publicar una mascota encontrada siempre es sin cargo.';
            }

            dogOption.href = routes[action].dog;
            catOption.href = routes[action].cat;
        }

        // Event listeners
        emergencyBtn?.addEventListener('click', openModal);

        /* Any element marked data-report-trigger opens the same flow. */
        document.querySelectorAll('[data-report-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                openModal();
            });
        });
        closeBtn.addEventListener('click', closeModal);
        modalBackdrop.addEventListener('click', closeModal);
        backBtn.addEventListener('click', showStep1);

        // Prevent modal content clicks from closing modal
        modalContent.addEventListener('click', (e) => {
            e.stopPropagation();
        });

        // Step 1 option buttons
        document.querySelectorAll('[data-action]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const action = btn.getAttribute('data-action');
                showStep2(action);
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('show')) {
                closeModal();
            }
        });
    })();
</script>
@endpush
