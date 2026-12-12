{{-- Quick view: basics only, everything else lives in the full profile. --}}
<div x-show="open"
     x-cloak
     role="dialog"
     aria-modal="true"
     :aria-label="'Vista rápida MMN ' + (current.mmn || '')"
     @keydown.escape.window="close()"
     @keydown.arrow-left.window="step(-1)"
     @keydown.arrow-right.window="step(1)"
     class="fixed inset-0 z-[70]">

    <div x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="close()"
         class="absolute inset-0 bg-black/75 backdrop-blur-sm"></div>

    <div class="relative flex h-full items-end justify-center sm:items-center sm:p-4">
        <div x-show="open"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-6 opacity-0 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
             x-transition:leave="transition ease-in duration-120"
             x-transition:leave-start="translate-y-0 opacity-100 sm:scale-100"
             x-transition:leave-end="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
             @click.stop
             x-ref="panel"
             tabindex="-1"
             @keydown.tab="trapTab($event)"
             @touchstart.passive="dragStart($event)"
             @touchmove.passive="dragMove($event)"
             @touchend="dragEnd()"
             :style="dragOffset ? 'transform: translateY(' + dragOffset + 'px)' : ''"
             class="max-h-[92vh] w-full max-w-md overflow-y-auto overscroll-contain rounded-t-2xl bg-base-100 shadow-2xl focus:outline-none sm:rounded-2xl">

            {{-- Grab bar: the mobile dismiss gesture, and a big tap target of its own. --}}
            <button type="button"
                    @click="close()"
                    class="sticky top-0 z-10 flex w-full justify-center bg-base-100 py-2.5 sm:hidden"
                    aria-label="Cerrar vista rápida">
                <span class="h-1.5 w-10 rounded-full bg-base-content/25"></span>
            </button>

            <div class="relative">
                {{-- Same optimized thumbnail the grid already painted: no extra bytes,
                     and the frame stays blank rather than showing the previous pet. --}}
                <div class="relative aspect-square w-full overflow-hidden bg-base-300">
                    <div x-show="!photoLoaded" x-cloak class="absolute inset-0 animate-pulse bg-base-300"></div>

                    <img x-ref="photo"
                         :src="current.thumb"
                         :alt="'Foto del caso MMN ' + (current.mmn || '')"
                         x-on:load="photoLoaded = true"
                         x-on:error="photoLoaded = true"
                         :class="photoLoaded ? 'opacity-100 transition-opacity duration-200' : 'opacity-0'"
                         class="relative h-full w-full object-cover">
                </div>

                <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-base-100/95 px-3 py-1.5 text-xs font-bold shadow backdrop-blur">
                    <span class="h-2 w-2 rounded-full"
                          :class="{ 'bg-error': current.kind === 'lost', 'bg-success': current.kind === 'found', 'bg-info': current.kind === 'seen' }"></span>
                    <span x-text="current.kindLabel"></span>
                </span>

                {{-- Only after a click: a badge on the grid would let scammers pick targets at a glance. --}}
                <span x-show="current.reward"
                      x-cloak
                      class="absolute bottom-3 left-3 inline-flex items-center rounded-full bg-red-600 px-3 py-1.5 text-xs font-bold text-white shadow">
                    Hay Recompensa
                </span>

                <button type="button"
                        @click="close()"
                        class="dui-btn dui-btn-circle dui-btn-sm absolute right-3 top-3 z-20 border-none bg-base-100/95 shadow backdrop-blur hover:bg-base-100"
                        aria-label="Cerrar vista rápida">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <button type="button"
                        x-show="hasPrev"
                        @click="step(-1)"
                        class="dui-btn dui-btn-circle dui-btn-sm absolute left-2 top-1/2 z-20 hidden -translate-y-1/2 border-none bg-base-100/80 shadow backdrop-blur hover:bg-base-100 sm:inline-flex"
                        aria-label="Publicación anterior">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                <button type="button"
                        x-show="hasNext"
                        @click="step(1)"
                        class="dui-btn dui-btn-circle dui-btn-sm absolute right-2 top-1/2 z-20 hidden -translate-y-1/2 border-none bg-base-100/80 shadow backdrop-blur hover:bg-base-100 sm:inline-flex"
                        aria-label="Publicación siguiente">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

            <div class="p-4">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="truncate text-lg font-semibold">
                        <span x-text="current.species"></span>
                        <span x-text="current.name || 'Sin nombre'"></span>
                    </h2>
                    <span class="shrink-0 font-mono text-xs font-bold tracking-tight text-base-content/60"
                          x-text="'MMN ' + (current.mmn || '')"></span>
                </div>

                <dl class="mt-3 divide-y divide-base-200 text-sm">
                    <div class="flex items-center justify-between gap-4 py-2">
                        <dt class="text-base-content/60">Sexo</dt>
                        <dd class="text-right font-medium">
                            <span x-text="current.genderEmoji"></span>
                            <span x-text="current.gender"></span>
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2">
                        <dt class="shrink-0 text-base-content/60">Zona</dt>
                        <dd class="text-right font-medium" x-text="current.area"></dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-2">
                        <dt class="shrink-0 text-base-content/60" x-text="current.dateCaption"></dt>
                        <dd class="text-right">
                            <span class="block font-medium" x-text="current.date"></span>
                            <span class="block text-xs text-base-content/50" x-text="current.dateRelative"></span>
                        </dd>
                    </div>
                </dl>

                <a :href="current.url" class="dui-btn dui-btn-primary mt-4 w-full">
                    Ver ficha completa
                </a>

                <button type="button" @click="close()" class="dui-btn dui-btn-ghost mt-2 w-full">
                    Cerrar
                </button>

                <p class="mt-3 text-center text-xs text-base-content/40">
                    Tocá fuera de la tarjeta, deslizá hacia abajo o presioná Esc para volver al muro.
                </p>
            </div>
        </div>
    </div>
</div>
