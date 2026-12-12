{{-- Story highlights under the masthead: the week's happy endings, so whoever is
     still searching sees that pets do come home. Hidden on a week without any. --}}
@if($reunions->isNotEmpty())
<section class="mx-auto max-w-[975px] pb-4 sm:pb-6"
         aria-labelledby="mm-reunions-title"
         x-data="reunionStories">

    <div class="flex items-baseline justify-between gap-3 px-4 sm:px-6">
        <h2 id="mm-reunions-title" class="text-sm font-semibold">
            <span aria-hidden="true">💜</span>
            Reencuentros de esta semana
        </h2>
        <span class="shrink-0 text-xs tabular-nums text-base-content/60">
            {{ $reunions->count() }} {{ $reunions->count() === 1 ? 'volvió' : 'volvieron' }} a casa
            · <a href="{{ route('reunions.index') }}" class="dui-link dui-link-hover" data-reunions-wall-link>Ver todos</a>
        </span>
    </div>
    <p class="px-4 text-xs text-base-content/60 sm:px-6">
        Cada semana alguien vuelve a casa. Si estás buscando, no aflojes.
    </p>

    <div x-ref="row"
         class="mt-3 flex snap-x gap-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:gap-5 sm:px-6 [&::-webkit-scrollbar]:hidden">
        @foreach($reunions as $post)
            <x-wall-reunion-story :post="$post" />
        @endforeach
    </div>

    {{-- Story viewer: one reunion at a time, tap the sides of the photo to move. --}}
    <div x-show="open"
         x-cloak
         role="dialog"
         aria-modal="true"
         :aria-label="'Reencuentro de ' + (current.name || '')"
         @keydown.escape.window="close()"
         @keydown.arrow-left.window="step(-1)"
         @keydown.arrow-right.window="step(1)"
         class="fixed inset-0 z-[70]">

        <div x-show="open"
             x-transition.opacity.duration.150ms
             @click="close()"
             class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>

        <div class="relative flex h-full items-end justify-center sm:items-center sm:p-4">
            <div x-show="open"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="translate-y-6 opacity-0 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click.stop
                 x-ref="panel"
                 tabindex="-1"
                 class="max-h-[92vh] w-full max-w-md overflow-y-auto overscroll-contain rounded-t-2xl bg-base-100 shadow-2xl focus:outline-none sm:rounded-2xl">

                <div class="relative">
                    <div class="relative aspect-square w-full overflow-hidden bg-base-300">
                        <img :src="current.thumb"
                             :alt="'Foto de ' + (current.name || '')"
                             class="h-full w-full object-cover">

                        <div class="pointer-events-none absolute inset-x-0 top-0 h-24 bg-gradient-to-b from-black/60 to-transparent"></div>
                        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-black/70 to-transparent"></div>

                        {{-- Progress segments, like a story reel. --}}
                        <div class="absolute inset-x-3 top-3 flex gap-1" aria-hidden="true">
                            <template x-for="(_, i) in count" :key="i">
                                <span class="h-0.5 flex-1 rounded-full"
                                      :class="i <= index ? 'bg-white' : 'bg-white/35'"></span>
                            </template>
                        </div>

                        <div class="absolute inset-x-3 top-6 flex items-center gap-2 text-white">
                            <span class="inline-flex items-center gap-1 rounded-full bg-gradient-to-tr from-amber-400 via-pink-500 to-fuchsia-600 px-2.5 py-1 text-xs font-bold shadow">
                                <span aria-hidden="true">🏠</span>
                                ¡Volvió a casa!
                            </span>
                            <span class="text-xs text-white/85" x-text="current.when"></span>

                            <button type="button"
                                    @click="close()"
                                    class="dui-btn dui-btn-circle dui-btn-sm ml-auto border-none bg-black/40 text-white hover:bg-black/60"
                                    aria-label="Cerrar historia">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        <button type="button"
                                x-show="index > 0"
                                @click="step(-1)"
                                class="absolute inset-y-16 left-0 w-1/3 focus:outline-none"
                                aria-label="Reencuentro anterior"></button>
                        <button type="button"
                                x-show="index < count - 1"
                                @click="step(1)"
                                class="absolute inset-y-16 right-0 w-1/3 focus:outline-none"
                                aria-label="Reencuentro siguiente"></button>

                        <div class="pointer-events-none absolute inset-x-4 bottom-3 text-white">
                            <p class="text-lg font-semibold leading-tight">
                                <span x-text="current.species"></span>
                                <span x-text="current.name"></span>
                            </p>
                            <p class="text-xs text-white/80" x-text="current.area"></p>
                        </div>
                    </div>
                </div>

                <div class="p-4">
                    <p class="text-base font-semibold text-pink-600 dark:text-pink-400" x-text="current.headline"></p>

                    <p x-show="current.story"
                       class="mt-2 whitespace-pre-line text-sm leading-relaxed text-base-content/80"
                       x-text="current.story"></p>

                    <figure x-show="current.testimonial"
                            class="mt-3 rounded-xl border-l-4 border-pink-500 bg-pink-500/10 p-3">
                        <blockquote class="whitespace-pre-line text-sm italic leading-relaxed">
                            “<span x-text="current.testimonial"></span>”
                        </blockquote>
                        <figcaption class="mt-1 text-xs font-semibold text-base-content/70"
                                    x-text="'— ' + current.testimonialAuthor"></figcaption>
                    </figure>

                    <div x-show="helpersCount() > 0" class="mt-3 flex items-center gap-2" data-story-helpers>
                        <div class="flex -space-x-2" x-show="helpers().length > 0">
                            <template x-for="face in helpers()" :key="face.username">
                                <img :src="face.avatar"
                                     :alt="'@' + face.username"
                                     width="28"
                                     height="28"
                                     class="h-7 w-7 rounded-full bg-base-200 object-cover ring-2 ring-base-100">
                            </template>
                        </div>
                        <p class="text-xs text-base-content/70"
                           x-text="helpersCount() === 1 ? 'Una persona de la comunidad acompañó la búsqueda' : helpersCount() + ' personas de la comunidad acompañaron la búsqueda'"></p>
                    </div>

                    <a :href="current.url" class="dui-btn dui-btn-primary mt-4 w-full">
                        <span x-text="current.fullStory ? 'Leer la historia completa' : 'Ver la ficha del reencuentro'"></span>
                    </a>

                    <div class="mt-2 flex gap-2">
                        <button type="button"
                                @click="step(-1)"
                                :disabled="index <= 0"
                                class="dui-btn dui-btn-ghost flex-1">
                            Anterior
                        </button>
                        <button type="button"
                                @click="index < count - 1 ? step(1) : close()"
                                class="dui-btn dui-btn-ghost flex-1"
                                x-text="index < count - 1 ? 'Siguiente' : 'Volver al muro'"></button>
                    </div>

                    <p class="mt-3 rounded-box bg-base-200 px-3 py-2 text-center text-xs leading-5 text-base-content/70">
                        ¿Seguís buscando? Mantené tu publicación activa y compartila:
                        así empezaron todas estas historias. 💜
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script @cspNonce>
    document.addEventListener('alpine:init', () => {
        Alpine.data('reunionStories', () => ({
            open: false,
            current: {},
            index: -1,
            count: 0,
            lastFocused: null,

            init() {
                this.$refs.row.addEventListener('click', (event) => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;

                    const bubble = event.target.closest('.mm-reunion');
                    if (!bubble) return;

                    event.preventDefault();
                    this.show(bubble);
                });
            },

            helpersCount() {
                return parseInt(this.current.helpersCount || '0', 10);
            },

            helpers() {
                try {
                    return JSON.parse(this.current.helpers || '[]');
                } catch (error) {
                    return [];
                }
            },

            bubbles() {
                return Array.from(this.$refs.row.querySelectorAll('.mm-reunion'));
            },

            show(el) {
                if (!this.open) {
                    this.lastFocused = document.activeElement;
                }

                const bubbles = this.bubbles();

                this.current = { ...el.dataset };
                this.index = bubbles.indexOf(el);
                this.count = bubbles.length;
                this.open = true;
                document.body.style.overflow = 'hidden';

                this.$nextTick(() => {
                    this.$refs.panel?.scrollTo({ top: 0 });
                    this.$refs.panel?.focus({ preventScroll: true });
                });
            },

            step(delta) {
                if (!this.open) return;

                const next = this.bubbles()[this.index + delta];
                if (next) this.show(next);
            },

            close() {
                if (!this.open) return;

                this.open = false;
                this.index = -1;
                document.body.style.overflow = '';

                if (this.lastFocused && document.contains(this.lastFocused)) {
                    this.lastFocused.focus({ preventScroll: true });
                }

                this.lastFocused = null;
            },
        }));
    });
</script>
@endpush
@endif
