@if($hasStory)
    <section id="historia" data-nav="Historia" class="post-card dui-card rounded-2xl border-l-4 border-purple-500 bg-purple-500/10 p-4">
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-6 w-6 shrink-0 text-purple-500" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-bold text-base-content">📖 {{ $title }}</h2>
                    <span class="dui-badge dui-badge-sm gap-1 border-0 bg-purple-500/20 text-[11px] font-semibold text-base-content">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                        Privado
                    </span>
                </div>

                @if($canView)
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-base-content/80">{{ $story }}</p>
                    <div class="mt-3 border-t border-purple-500/30 pt-3">
                        <p class="text-xs italic text-base-content/60">
                            ℹ️ Esta información es privada y solo visible para administradores, moderadores y miembros de grupos de búsqueda para ayudar en la investigación del caso.
                        </p>
                    </div>
                @else
                    <p class="mt-2 text-sm leading-relaxed text-base-content/80">
                        Este caso tiene una historia privada con detalles reservados para la investigación.
                    </p>
                    <p class="mt-2 text-xs italic text-base-content/60">
                        🔒 Su contenido solo está disponible para administradores, moderadores y miembros de grupos de búsqueda.
                    </p>
                @endif
            </div>
        </div>
    </section>
@endif
