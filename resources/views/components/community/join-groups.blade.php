<section id="comunidad" data-nav="Comunidad"
    x-data="{
        joined: { whatsapp: false, telegram: false },
        init() {
            try {
                this.joined.whatsapp = localStorage.getItem('community_joined_whatsapp') === '1';
                this.joined.telegram = localStorage.getItem('community_joined_telegram') === '1';
            } catch (e) {}
        },
        markJoined(channel) {
            this.joined[channel] = true;
            try { localStorage.setItem('community_joined_' + channel, '1'); } catch (e) {}
        },
    }"
    class="post-card dui-card overflow-hidden border-2 border-emerald-500/40 bg-base-100 text-left shadow-md">

    <div class="bg-gradient-to-br from-emerald-50 via-base-100 to-sky-50 p-5 dark:from-emerald-950/40 dark:via-base-100 dark:to-sky-950/40 sm:p-6">
        <div class="flex flex-wrap items-center gap-2">
            <span class="dui-badge dui-badge-success gap-1 font-semibold uppercase tracking-wide">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>
                Comunidad
            </span>
            <span class="text-xs font-semibold text-base-content/60">Gratis · Te sumás en un toque</span>
        </div>

        <h2 class="mt-3 text-xl font-bold leading-tight text-base-content sm:text-2xl">
            @if ($isFound)
                Ayudanos a que {{ $petName ?? 'esta mascota' }} vuelva a casa
            @else
                Buscá a {{ $petName ?? 'tu mascota' }} junto a la comunidad
            @endif
        </h2>

        <p class="mt-2 text-sm leading-relaxed text-base-content/80 sm:text-base">
            @if ($isFound)
                En nuestros grupos hay familias buscando a sus mascotas <strong>en este momento</strong>.
                Sumate para que vean el caso, enterarte de posibles coincidencias y pedir ayuda con el tránsito.
            @else
                Vecinos, rescatistas y familias que pasaron por lo mismo <strong>difunden tu caso, te avisan si ven algo
                y te acompañan</strong> en la búsqueda. Mientras más ojos, más chances.
            @endif
        </p>

        <ul class="mt-4 flex flex-col gap-2 text-sm text-base-content/80">
            @foreach ($benefits() as $benefit)
                <li class="flex items-start gap-2">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    <span>{{ $benefit }}</span>
                </li>
            @endforeach
        </ul>

        <div class="mt-5 grid grid-cols-1 gap-3 {{ $offersBoth() ? 'sm:grid-cols-2' : '' }}">
            @if ($whatsappUrl !== '')
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                   @click="markJoined('whatsapp')"
                   class="group flex items-center gap-3 rounded-2xl bg-[#25D366] px-4 py-3 text-white shadow-md transition hover:bg-[#1ebe5a] hover:shadow-lg focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-300">
                    <svg class="h-8 w-8 shrink-0" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/></svg>
                    <span class="min-w-0 flex-1">
                        <span class="block text-base font-bold leading-tight">
                            <span x-show="!joined.whatsapp">Unirme al grupo de WhatsApp</span>
                            <span x-show="joined.whatsapp" x-cloak>Abrir el grupo de WhatsApp</span>
                        </span>
                        <span class="block text-xs leading-snug text-white/90">Charlá con la comunidad y pedí ayuda en tu zona</span>
                    </span>
                    <svg x-show="!joined.whatsapp" class="h-5 w-5 shrink-0 transition group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    <svg x-show="joined.whatsapp" x-cloak class="h-6 w-6 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                </a>
            @endif

            @if ($telegramUrl !== '')
                <a href="{{ $telegramUrl }}" target="_blank" rel="noopener noreferrer"
                   @click="markJoined('telegram')"
                   class="group flex items-center gap-3 rounded-2xl bg-[#229ED9] px-4 py-3 text-white shadow-md transition hover:bg-[#1c8cc2] hover:shadow-lg focus:outline-none focus-visible:ring-4 focus-visible:ring-sky-300">
                    <svg class="h-8 w-8 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                    <span class="min-w-0 flex-1">
                        <span class="block text-base font-bold leading-tight">
                            <span x-show="!joined.telegram">Unirme a la comunidad de Telegram</span>
                            <span x-show="joined.telegram" x-cloak>Abrir la comunidad de Telegram</span>
                        </span>
                        <span class="block text-xs leading-snug text-white/90">Avisos automáticos de coincidencias y avistajes</span>
                    </span>
                    <svg x-show="!joined.telegram" class="h-5 w-5 shrink-0 transition group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    <svg x-show="joined.telegram" x-cloak class="h-6 w-6 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                </a>
            @endif
        </div>

        <p class="mt-4 flex items-start gap-2 text-xs text-base-content/60">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 0h10.5a1.5 1.5 0 0 1 1.5 1.5v6a1.5 1.5 0 0 1-1.5 1.5H6.75a1.5 1.5 0 0 1-1.5-1.5v-6a1.5 1.5 0 0 1 1.5-1.5z" /></svg>
            <span>Espacios privados y moderados por el equipo de Misión Mascota, solo para familias con un caso. Podés salir cuando quieras.</span>
        </p>
    </div>
</section>
