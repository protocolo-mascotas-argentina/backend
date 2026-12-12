@extends('layouts.landing')

@section('title', "¿{$lostPet->pet_name} es la mascota encontrada? - Misión Mascota")

@section('content')

@include('landing.header')

<div class="bg-base-200 pb-28 pt-4 sm:pb-12 sm:pt-10"
     x-data="comparisonReport({
        isAuth: {{ $isAuth ? 'true' : 'false' }},
        csrf: '{{ csrf_token() }}',
        vote: @js($currentVote),
        upUrl: '{{ route('pet.matches.upvote', $petComparison->id) }}',
        downUrl: '{{ route('pet.matches.downvote', $petComparison->id) }}',
        photos: { lost: @js($lostPhotos), found: @js($foundPhotos) },
     })">
    <div class="mx-auto flex max-w-5xl flex-col gap-4 px-4 sm:gap-6 sm:px-6 lg:px-8">

        <header class="text-center">
            <h1 class="text-2xl font-bold sm:text-4xl">¿Son la misma mascota?</h1>
            <p class="mt-1 text-sm text-base-content/70 sm:text-base">Mirá las fotos y votá abajo.</p>
        </header>

        {{-- Las fotos van primero y juntas, también en el celular: es lo único que
             hace falta mirar para votar. Todo lo demás queda debajo. --}}
        <section class="dui-card border border-base-300 bg-base-100 shadow-sm">

            {{-- Modo lado a lado --}}
            <div class="grid grid-cols-2 gap-2 p-2 sm:gap-4 sm:p-4" x-show="mode === 'side'">
                <article class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-error/30">
                    <button type="button" class="relative block aspect-square w-full bg-base-200"
                            @click="zoom(photo('lost'))" aria-label="Ampliar la foto del perdido">
                        <img :src="photo('lost')" alt="{{ $lostPet->pet_name }}"
                             class="absolute inset-0 h-full w-full object-cover">
                        <span class="dui-badge dui-badge-error dui-badge-sm absolute left-2 top-2 font-bold">Perdido</span>
                        <x-comparison.zoom-icon />
                    </button>

                    <x-comparison.photo-strip side="lost" tone="error" />

                    <div class="flex min-w-0 flex-col gap-0.5 p-2 sm:p-3">
                        <h2 class="truncate text-sm font-bold sm:text-base">{{ $lostPet->pet_name ?: 'Sin nombre' }}</h2>
                        <p class="text-xs text-base-content/70 sm:text-sm">
                            <span class="hidden sm:inline">Se perdió el </span>{{ $lostPet->lost_at?->format('d/m') }}<span class="hidden sm:inline">{{ $lostPet->lost_at?->format('/Y') }}</span>
                        </p>
                        @if ($lostPet->petable)
                            <a href="{{ route('pet.profile', $lostPet->petable) }}" class="dui-link font-mono text-xs">
                                {{ $lostPet->petable->reference() }} ↗
                            </a>
                        @endif
                    </div>
                </article>

                <article class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-success/30">
                    <button type="button" class="relative block aspect-square w-full bg-base-200"
                            @click="zoom(photo('found'))" aria-label="Ampliar la foto del encontrado">
                        <img :src="photo('found')" alt="{{ $foundPet->pet_name }}"
                             class="absolute inset-0 h-full w-full object-cover">
                        <span class="dui-badge dui-badge-success dui-badge-sm absolute left-2 top-2 font-bold">Encontrado</span>
                        <x-comparison.zoom-icon />
                    </button>

                    <x-comparison.photo-strip side="found" tone="success" />

                    <div class="flex min-w-0 flex-col gap-0.5 p-2 sm:p-3">
                        <h2 class="truncate text-sm font-bold sm:text-base">{{ $foundPet->pet_name ?: 'Sin nombre' }}</h2>
                        <p class="text-xs text-base-content/70 sm:text-sm">
                            <span class="hidden sm:inline">La encontraron el </span>{{ $foundPet->found_at?->format('d/m') }}<span class="hidden sm:inline">{{ $foundPet->found_at?->format('/Y') }}</span>
                        </p>
                        @if ($foundPet->petable)
                            <a href="{{ route('pet.profile', $foundPet->petable) }}" class="dui-link font-mono text-xs">
                                {{ $foundPet->petable->reference() }} ↗
                            </a>
                        @endif
                    </div>
                </article>
            </div>

            {{-- Modo superpuesto: las dos fotos en el mismo marco, con fundido.
                 Tocar la foto alterna entre las dos. --}}
            <div class="flex flex-col gap-3 p-2 sm:p-4" x-show="mode === 'overlay'" x-cloak>
                <div role="tablist" class="dui-tabs dui-tabs-boxed self-center">
                    <button type="button" role="tab" class="dui-tab" @click="showSide('lost')"
                            :class="side === 'lost' ? 'dui-tab-active' : ''">
                        Perdido
                    </button>
                    <button type="button" role="tab" class="dui-tab" @click="showSide('found')"
                            :class="side === 'found' ? 'dui-tab-active' : ''">
                        Encontrado
                    </button>
                </div>

                <button type="button" class="relative mx-auto block aspect-square w-full max-w-lg overflow-hidden rounded-xl border-4 bg-base-200 transition-colors"
                        :class="side === 'lost' ? 'border-error' : 'border-success'"
                        @click="swap()"
                        title="Tocá la foto para alternar entre las dos">
                    <img :src="photo('lost')" alt="{{ $lostPet->pet_name }}"
                         class="absolute inset-0 h-full w-full object-cover transition-opacity duration-300"
                         :class="side === 'lost' ? 'opacity-100' : 'opacity-0'">
                    <img :src="photo('found')" alt="{{ $foundPet->pet_name }}"
                         class="absolute inset-0 h-full w-full object-cover transition-opacity duration-300"
                         :class="side === 'found' ? 'opacity-100' : 'opacity-0'">

                    <span class="dui-badge absolute left-2 top-2 font-bold"
                          :class="side === 'lost' ? 'dui-badge-error' : 'dui-badge-success'"
                          x-text="side === 'lost' ? 'Perdido' : 'Encontrado'"></span>
                </button>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <button type="button" class="dui-btn dui-btn-sm"
                            :class="auto ? 'dui-btn-primary' : 'dui-btn-outline'"
                            @click="toggleAuto()"
                            x-text="auto ? 'Detener alternancia' : 'Alternar solo'"></button>
                    <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" @click="zoom(photo(side))">Ampliar</button>
                </div>

                {{-- Qué foto de cada lado entra en la comparación --}}
                <div class="grid grid-cols-2 gap-3"
                     x-show="photos.lost.length > 1 || photos.found.length > 1" x-cloak>
                    <div class="min-w-0">
                        <p class="px-3 text-xs font-bold uppercase tracking-wide text-error">Perdido</p>
                        <x-comparison.photo-strip side="lost" tone="error" />
                    </div>
                    <div class="min-w-0">
                        <p class="px-3 text-xs font-bold uppercase tracking-wide text-success">Encontrado</p>
                        <x-comparison.photo-strip side="found" tone="success" />
                    </div>
                </div>
            </div>

            <div class="flex justify-center px-2 pb-3">
                <div class="dui-join">
                    <button type="button" @click="setMode('side')"
                            class="dui-btn dui-btn-xs dui-join-item sm:dui-btn-sm"
                            :class="mode === 'side' ? 'dui-btn-primary' : ''">
                        Lado a lado
                    </button>
                    <button type="button" @click="setMode('overlay')"
                            class="dui-btn dui-btn-xs dui-join-item sm:dui-btn-sm"
                            :class="mode === 'overlay' ? 'dui-btn-primary' : ''">
                        Superpuestas
                    </button>
                </div>
            </div>

            <x-comparison.few-photos class="mx-2 mb-3 sm:mx-4" :sides="[
                ['name' => $lostPet->pet_name ?: 'la mascota perdida', 'photos' => count($lostPhotos)],
                ['name' => $foundPet->pet_name ?: 'la mascota encontrada', 'photos' => count($foundPhotos)],
            ]" />

            <div class="flex flex-col items-center gap-2 border-t border-base-300 px-4 py-3 text-center text-sm">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="dui-badge dui-badge-primary font-bold">{{ $similarityLabel }}</span>
                    <x-comparison.photo-chip :score="$petComparison->photoSimilarityScore()" />
                    @if ($petComparison->distance !== null)
                        <span class="dui-badge dui-badge-ghost">{{ $petComparison->distance }} km de distancia</span>
                    @endif
                    @if ($streetDays !== null)
                        <span class="dui-badge dui-badge-ghost">{{ $streetDays }} días en la calle</span>
                    @endif
                    @if ($matchCase)
                        <span class="dui-badge {{ $matchCase->state->badgeClass() }}">{{ $matchCase->state->label() }}</span>
                    @endif
                </div>

                {{-- "Encontrado" confunde: no es una mascota que alguien se quedó. Se
                     explica una sola vez, acá. --}}
                <p class="text-base-content/70">
                    <span class="font-semibold text-success">Encontrado</span> quiere decir
                    <strong>en tránsito</strong>: alguien la encontró y la cuida hasta que aparezca su familia.
                </p>
                <p class="text-base-content/60">Tu voto ayuda a que las dos familias puedan contactarse y a que el equipo abra el caso.</p>
            </div>
        </section>

        <x-contact-unlock.card :pair="$petComparison" />

        <section class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="grid gap-4 p-4 sm:grid-cols-2">
                <x-comparison.story label="Historia del perdido" tone="error"
                                    :story="$lostPet->getStory()" :description="$lostPet->petable?->description" />
                <x-comparison.story label="Historia del encontrado" tone="success"
                                    :story="$foundPet->getStory()" :description="$foundPet->petable?->description" />
            </div>
        </section>

        {{-- Voto de la comunidad: cada opción dice qué provoca. En el celular lo
             reemplaza la barra fija de abajo. --}}
        <section class="dui-card hidden border border-base-300 bg-base-100 shadow-sm sm:flex" id="tu-opinion">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-base-300 px-4 py-3">
                <h2 class="font-semibold">¿Qué ves vos?</h2>
                {{-- Quién ya opinó, nunca hacia dónde: las fotos deciden, no la multitud. --}}
                <div class="flex items-center gap-2" data-voters x-show="vote !== null || {{ $votersCount - ($currentVote ? 1 : 0) }} > 0">
                    <x-avatar-stack :faces="$voterFaces" :total="$votersCount - ($currentVote ? 1 : 0)">
                        @auth
                            <x-slot:before>
                                <span x-show="vote !== null" x-cloak class="rounded-full ring-2 ring-base-100" data-viewer-face>
                                    <x-user-avatar :user="auth()->user()" :size="28" :icon-only="true" />
                                </span>
                            </x-slot:before>
                        @endauth
                    </x-avatar-stack>
                    <span class="text-xs text-base-content/60"
                          x-text="votersLabel({{ $votersCount - ($currentVote ? 1 : 0) }})"></span>
                </div>
            </header>

            <div class="grid gap-3 p-4 sm:grid-cols-2">
                <button type="button" @click="cast('up')"
                        class="dui-card h-full border-2 p-4 text-left transition hover:border-success"
                        :class="vote === 'up' ? 'border-success bg-success/10' : 'border-base-300'">
                    <div class="text-3xl">🐶</div>
                    <p class="mt-2 text-lg font-bold">Se parecen</p>
                    <p class="text-sm text-base-content/70">
                        Suma para que el caso se habilite y las familias se pongan en contacto.
                    </p>
                    <span class="dui-badge dui-badge-success dui-badge-sm mt-3" x-show="vote === 'up'" x-cloak>Tu voto</span>
                </button>

                <button type="button" @click="cast('down')"
                        class="dui-card h-full border-2 p-4 text-left transition hover:border-error"
                        :class="vote === 'down' ? 'border-error bg-error/10' : 'border-base-300'">
                    <div class="text-3xl">🙅</div>
                    <p class="mt-2 text-lg font-bold">No se parecen</p>
                    <p class="text-sm text-base-content/70">
                        Baja la coincidencia del listado y ayuda a afinar el motor de comparación.
                    </p>
                    <span class="dui-badge dui-badge-error dui-badge-sm mt-3" x-show="vote === 'down'" x-cloak>Tu voto</span>
                </button>
            </div>

            <p class="px-4 pb-4 text-sm text-base-content/60">
                ¿Notaste algo que el motor no ve? <a href="#comentarios" class="dui-link">Dejá un comentario</a>.
            </p>
        </section>

        {{-- El recorrido de una coincidencia y en qué punto está esta, juntos. --}}
        <section class="dui-card border border-base-300 bg-base-100 shadow-sm">
            <header class="border-b border-base-300 px-4 py-3">
                <h2 class="font-semibold">¿Qué pasa después?</h2>
            </header>

            <div class="flex flex-col gap-4 p-4">
                @if ($petComparison->isOwnerDismissed())
                    <div class="dui-alert dui-alert-warning text-sm">Una de las familias revisó esta coincidencia y dijo que no es su mascota.</div>
                @endif

                <x-review-lists.add-to-list :pair="$petComparison" />

                <ul class="dui-steps dui-steps-vertical w-full text-sm sm:dui-steps-horizontal">
                    <li class="dui-step dui-step-primary">Detectada</li>
                    <li class="dui-step {{ $currentStep >= 2 ? 'dui-step-primary' : '' }}">La comunidad revisa</li>
                    <li class="dui-step {{ $currentStep >= 3 ? 'dui-step-primary' : '' }}">Caso con las familias</li>
                    <li class="dui-step {{ $currentStep >= 4 ? 'dui-step-primary' : '' }}">Resultado</li>
                </ul>

                @if ($matchCase)
                    <div class="dui-alert {{ $matchCase->state->isOpen() ? 'dui-alert-info' : '' }} flex-col items-start gap-2 sm:flex-row sm:items-center">
                        <div class="flex-1">
                            <p class="font-semibold">Esta coincidencia ya es un caso en curso</p>
                            <p class="text-sm">{{ $matchCase->state->description() }}</p>
                        </div>
                        @can('manage posts')
                            <a href="{{ route('admin.match-cases.show', $matchCase) }}" class="dui-btn dui-btn-sm dui-btn-primary">
                                Abrir el caso
                            </a>
                        @endcan
                    </div>
                @else
                    <div class="rounded-xl bg-base-200 p-4">
                        <p class="font-semibold">¿Es tu mascota, o vos la encontraste?</p>
                        <p class="mt-1 text-sm text-base-content/70">
                            Escribinos y el equipo abre el caso para que puedan verificarlo con acompañamiento.
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ $whatsAppLink ?? '#' }}" target="_blank" rel="noopener"
                               class="dui-btn dui-btn-success dui-btn-sm">Consultar por WhatsApp</a>

                            @can('manage posts')
                                <form method="POST" action="{{ route('admin.match-cases.promote', $petComparison) }}"
                                      data-confirm="Se avisa a las dos familias y arranca el proceso de revisión con sus acciones."
                                      data-confirm-title="¿Habilitar esta coincidencia?"
                                      data-confirm-button="Sí, habilitar">
                                    @csrf
                                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Habilitar para revisión</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- Qué coincide y qué no, para quien quiera el detalle. Cerrado en el
             celular, abierto en pantallas grandes. --}}
        <details class="group dui-card border border-base-300 bg-base-100 shadow-sm"
                 x-init="if (window.matchMedia('(min-width: 640px)').matches) { $el.open = true }">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden">
                <div>
                    <h2 class="font-semibold">Dato por dato</h2>
                    <p class="text-sm text-base-content/60">
                        Similitud del motor: {{ $petComparison->match }}% ·
                        {{ $traitsSummary['matching'] }} de {{ $traitsSummary['known'] }} datos coinciden
                    </p>
                </div>
                <svg class="h-5 w-5 shrink-0 text-base-content/50 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </summary>

            <div class="border-t border-base-300">
                <div class="grid grid-cols-[1fr_1fr_2rem] gap-x-3 px-4 pt-3 text-xs font-bold uppercase tracking-wide">
                    <span class="text-error">Perdido</span>
                    <span class="text-success">Encontrado</span>
                    <span></span>
                </div>

                <ul class="divide-y divide-base-300">
                    @foreach ($traits as $trait)
                        <li class="grid grid-cols-[1fr_1fr_2rem] items-center gap-x-3 gap-y-1 px-4 py-3">
                            <p class="col-span-3 text-xs font-medium text-base-content/60">
                                {{ $trait['label'] }}
                                @if ($trait['note'])
                                    <span class="font-normal text-base-content/50">· {{ $trait['note'] }}</span>
                                @endif
                            </p>
                            <span class="break-words text-sm">{{ $trait['lost'] }}</span>
                            <span class="break-words text-sm">{{ $trait['found'] }}</span>
                            <x-comparison.trait-mark :status="$trait['status']" />
                        </li>
                    @endforeach

                    <li class="grid grid-cols-[1fr_1fr_2rem] items-center gap-x-3 gap-y-1 px-4 py-3">
                        <p class="col-span-3 text-xs font-medium text-base-content/60">Colores</p>
                        <x-comparison.color-swatches :colors="$coatColors['lost']" />
                        <x-comparison.color-swatches :colors="$coatColors['found']" />
                        <x-comparison.trait-mark :status="$coatColors['status']" />
                    </li>
                </ul>
            </div>
        </details>

        @include('matches.partials._comments')

        {{-- Compartir. En pantallas grandes se ve la imagen que viaja con el enlace
             al pegarlo en WhatsApp; en el celular serían las mismas dos fotos de
             arriba, así que quedan sólo los botones. --}}
        <section class="dui-card border border-base-300 bg-base-100 p-4 shadow-sm" id="compartir"
                 x-data="{ copied: false, copy() { navigator.clipboard.writeText('{{ $shareUrl }}').then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }">
            <h2 class="font-semibold">Compartir esta comparativa</h2>
            <p class="mt-1 text-sm text-base-content/70">
                Pasásela a la familia que busca o a quien tiene la mascota en tránsito.
            </p>

            <div class="mt-3 grid gap-4 sm:grid-cols-[minmax(0,260px)_1fr] sm:items-center">
                <div class="hidden sm:block">
                    <x-comparison.preview :pet-comparison="$petComparison" :linked="false" />
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ $shareWhatsAppLink }}" target="_blank" rel="noopener"
                       class="dui-btn dui-btn-success dui-btn-sm">Compartir por WhatsApp</a>
                    <button type="button" @click="copy()" class="dui-btn dui-btn-outline dui-btn-sm">
                        <span x-show="!copied">Copiar enlace</span>
                        <span x-show="copied" x-cloak>Enlace copiado</span>
                    </button>
                </div>
            </div>
        </section>

        <p class="text-center font-mono text-xs text-base-content/50">
            Similitud {{ $petComparison->reference() }}
            @if ($matchCase)
                · Caso {{ $matchCase->reference() }}
            @endif
            · generada el {{ $petComparison->created_at->format('d/m/Y') }}
            · actualizada {{ $petComparison->updated_at->diffForHumans() }}
        </p>
    </div>

    {{-- Barra fija: en el celular las acciones quedan siempre a mano. --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-base-300 bg-base-100/95 p-3 backdrop-blur sm:hidden">
        <div class="flex items-center gap-2">
            <span class="shrink-0 text-xs font-semibold text-base-content/70">¿Son la misma?</span>
            <button type="button" @click="cast('up')"
                    class="dui-btn dui-btn-success dui-btn-sm flex-1"
                    :class="vote === 'up' ? '' : 'dui-btn-outline'">
                Se parecen
            </button>
            <button type="button" @click="cast('down')"
                    class="dui-btn dui-btn-error dui-btn-sm flex-1"
                    :class="vote === 'down' ? '' : 'dui-btn-outline'">
                No se parecen
            </button>
        </div>
    </div>

    <dialog class="dui-modal" x-ref="zoomModal">
        <div class="dui-modal-box max-w-3xl p-0">
            <img :src="zoomUrl" alt="Foto ampliada" class="w-full object-contain">
        </div>
        <form method="dialog" class="dui-modal-backdrop"><button>Cerrar</button></form>
    </dialog>
</div>

@push('scripts')
<script @cspNonce>
    function comparisonReport(config) {
        return {
            isAuth: config.isAuth,
            csrf: config.csrf,
            vote: config.vote,
            photos: config.photos,

            votersLabel(others) {
                if (this.vote !== null) {
                    return others === 0 ? 'Opinaste vos' : (others === 1 ? 'Vos y 1 persona más opinaron' : `Vos y ${others} personas más opinaron`);
                }

                return others === 1 ? '1 persona ya opinó' : `${others} personas ya opinaron`;
            },

            /* Modo de lectura de las fotos: 'side' las pone una al lado de la
               otra, 'overlay' las apila en un marco y alterna con fundido, que
               es como se compara si dos caras son la misma. */
            mode: 'side',
            side: 'lost',
            indexes: { lost: 0, found: 0 },
            auto: false,
            timer: null,
            zoomUrl: '',

            photo(which) {
                const list = this.photos[which] || [];

                return list[this.indexes[which]] || list[0] || '';
            },

            pick(which, index) {
                this.indexes[which] = index;

                if (this.mode === 'overlay') {
                    this.side = which;
                }
            },

            setMode(mode) {
                this.mode = mode;

                if (mode !== 'overlay') {
                    this.stopAuto();
                }
            },

            showSide(side) {
                this.stopAuto();
                this.side = side;
            },

            swap() {
                this.side = this.side === 'lost' ? 'found' : 'lost';
            },

            toggleAuto() {
                this.auto ? this.stopAuto() : this.startAuto();
            },

            startAuto() {
                this.auto = true;
                this.timer = setInterval(() => this.swap(), 1200);
            },

            stopAuto() {
                this.auto = false;

                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            },

            zoom(url) {
                if (!url) {
                    return;
                }

                this.zoomUrl = url;
                this.$refs.zoomModal.showModal();
            },

            async cast(type) {
                if (!this.isAuth) {
                    if (window.Swal) {
                        Swal.fire({
                            title: '¡También podés ayudar!',
                            text: 'Registrate como colaborador y ayudanos a confirmar o descartar coincidencias.',
                            icon: 'info',
                            confirmButtonText: 'Ok',
                        });
                    }
                    return;
                }

                const previous = this.vote;
                this.vote = type;

                try {
                    const response = await fetch(type === 'up' ? config.upUrl : config.downUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                    });

                    const data = await response.json();

                    if (data.status !== 'OK') {
                        this.vote = previous;
                    }
                } catch (error) {
                    console.error('Error voting comparison:', error);
                    this.vote = previous;
                }
            },
        };
    }
</script>
@endpush

@endsection
