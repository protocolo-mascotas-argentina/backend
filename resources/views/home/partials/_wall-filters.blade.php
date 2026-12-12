{{-- Species and "near me" for the front wall and /listado pages. State lives in the mm_wall cookie (see WallFilters). --}}
@include('home.partials._wall-filters-script')
<div class="flex items-center gap-2" x-data="wallFilters(@js($filters->toClient()))" data-wall-filters>
    <div class="inline-flex rounded-full bg-base-200 p-0.5" role="radiogroup" aria-label="Especie">
        <button type="button"
                role="radio"
                :aria-checked="species === ''"
                @click="setSpecies('')"
                :class="species === '' ? 'bg-base-100 text-base-content shadow-sm' : 'text-base-content/60 hover:text-base-content'"
                class="rounded-full px-3 py-1 text-xs font-semibold transition">
            Todos
        </button>
        <button type="button"
                role="radio"
                aria-label="Perros"
                title="Perros"
                :aria-checked="species === 'D'"
                @click="setSpecies('D')"
                :class="species === 'D' ? 'bg-base-100 text-base-content shadow-sm' : 'text-base-content/60 hover:text-base-content'"
                class="rounded-full px-2.5 py-1 transition">
            <svg class="h-4 w-4 fill-current" viewBox="0 0 576 512" aria-hidden="true"><path d="m309.6 158.5 23.1-138.7C334.6 8.4 344.5 0 356.1 0c7.5 0 14.5 3.5 19 9.5L392 32h52.1c12.7 0 24.9 5.1 33.9 14.1L496 64h56c13.3 0 24 10.7 24 24v24c0 44.2-35.8 80-80 80h-69.3l-5.1 30.5-112-64zM416 256.1V480c0 17.7-14.3 32-32 32h-32c-17.7 0-32-14.3-32-32V364.8c-24 12.3-51.2 19.2-80 19.2s-56-6.9-80-19.2V480c0 17.7-14.3 32-32 32H96c-17.7 0-32-14.3-32-32V249.8c-28.8-10.9-51.4-35.3-59.2-66.5L1 167.8c-4.3-17.1 6.1-34.5 23.3-38.8s34.5 6.1 38.8 23.3l3.9 15.5C70.5 182 83.3 192 98 192h205.8L416 256.1zM464 80a16 16 0 1 0-32 0 16 16 0 1 0 32 0z"/></svg>
        </button>
        <button type="button"
                role="radio"
                aria-label="Gatos"
                title="Gatos"
                :aria-checked="species === 'C'"
                @click="setSpecies('C')"
                :class="species === 'C' ? 'bg-base-100 text-base-content shadow-sm' : 'text-base-content/60 hover:text-base-content'"
                class="rounded-full px-2.5 py-1 transition">
            <svg class="h-4 w-4 fill-current" viewBox="0 0 576 512" aria-hidden="true"><path d="M320 192h17.1c22.1 38.3 63.5 64 110.9 64 11 0 21.8-1.4 32-4v228c0 17.7-14.3 32-32 32s-32-14.3-32-32V339.2L280 448h56c17.7 0 32 14.3 32 32s-14.3 32-32 32H192c-53 0-96-43-96-96V192.5c0-16.1-12-29.8-28-31.8l-7.9-1c-17.5-2.2-30-18.2-27.8-35.7S50.5 94 68 96.2l7.9 1c48 6 84.1 46.8 84.1 95.3v85.3c34.4-51.7 93.2-85.8 160-85.8zm160 26.5c-10 3.5-20.8 5.5-32 5.5-28.4 0-54-12.4-71.6-32-3.7-4.1-7-8.5-9.9-13.2C357.3 164 352 146.6 352 128V10.7C352 4.8 356.7.1 362.6 0h.2c3.3 0 6.4 1.6 8.4 4.2v.1l12.8 17 27.2 36.3L416 64h64l4.8-6.4L512 21.3l12.8-17v-.1c2-2.6 5.1-4.2 8.4-4.2h.2c5.9.1 10.6 4.8 10.6 10.7V128c0 17.3-4.6 33.6-12.6 47.6-11.3 19.8-29.6 35.2-51.4 42.9zM432 128a16 16 0 1 0-32 0 16 16 0 1 0 32 0zm48 16a16 16 0 1 0 0-32 16 16 0 1 0 0 32z"/></svg>
        </button>
    </div>

    <div class="relative" @keydown.escape="menu = false">
        <button type="button"
                @click="nearby ? (menu = !menu) : enableNearby()"
                :aria-expanded="nearby ? menu.toString() : null"
                :disabled="locating"
                :class="nearby ? 'bg-primary text-primary-content' : 'bg-base-200 text-base-content/70 hover:text-base-content'"
                class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold transition disabled:opacity-60">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/>
                <circle cx="12" cy="9.5" r="2.5"/>
            </svg>
            <span x-show="!nearby && !locating">Sólo mi zona</span>
            <span x-show="locating" x-cloak>Ubicando…</span>
            <span x-show="nearby" x-cloak x-text="'Cerca tuyo · ' + radius + ' km'"></span>
        </button>

        <div x-show="menu"
             x-cloak
             x-transition.opacity.duration.100ms
             @click.outside="menu = false"
             class="absolute right-0 z-20 mt-1.5 w-44 rounded-xl border border-base-300 bg-base-100 p-1 shadow-lg">
            <p class="px-3 pb-1 pt-1.5 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Distancia</p>
            <template x-for="km in radii" :key="km">
                <button type="button"
                        @click="setRadius(km)"
                        :class="km === radius ? 'font-semibold text-primary' : ''"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-left text-sm hover:bg-base-200">
                    <span x-text="'Hasta ' + km + ' km'"></span>
                    <svg x-show="km === radius" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 5 5 9-10"/>
                    </svg>
                </button>
            </template>
            <div class="my-1 border-t border-base-300"></div>
            <button type="button"
                    @click="disableNearby()"
                    class="w-full rounded-lg px-3 py-1.5 text-left text-sm text-base-content/70 hover:bg-base-200">
                Quitar filtro
            </button>
        </div>
    </div>

    <p x-show="notice" x-cloak x-transition.opacity role="status"
       class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-sm rounded-xl bg-neutral px-4 py-3 text-center text-sm text-neutral-content shadow-lg"
       x-text="notice"></p>
</div>
