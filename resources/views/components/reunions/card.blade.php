@props(['card', 'kinds', 'index' => 0])

<article @class(['rw-card group flex flex-col', 'is-ours' => $card->viaMisionMascota])
         style="--i: {{ $index % 12 }}"
         x-data="reunionCard(@js([
             'url' => route('reunions.react', ['type' => $card->type, 'id' => $card->id]),
             'counts' => $card->reactions,
             'mine' => $card->myReactions,
         ]))"
         data-reunion="{{ $card->key() }}">

    {{-- Polaroid --}}
    <figure class="rw-photo relative">
        <div class="relative aspect-[4/3] overflow-hidden rounded-[6px] bg-gradient-to-br from-orange-100 via-rose-50 to-amber-100 dark:from-orange-950/50 dark:via-stone-900 dark:to-rose-950/40">
            @if ($card->photoUrl)
                <img src="{{ $card->photoUrl }}" alt="{{ $card->petName }}, de vuelta en casa" loading="lazy"
                     class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]">
            @else
                <span class="flex h-full w-full items-center justify-center text-7xl" aria-hidden="true">{{ $card->placeholderEmoji() }}</span>
            @endif
            <div class="pointer-events-none absolute inset-0 shadow-[inset_0_0_0_1px_rgba(0,0,0,0.04),inset_0_-40px_60px_-30px_rgba(0,0,0,0.25)]"></div>
        </div>

        <span class="rw-tape" aria-hidden="true"></span>
        <span class="rw-hand absolute -bottom-3 left-4 rotate-[-4deg] rounded-full px-3 py-0.5 text-lg shadow-md">¡Volvió a casa!</span>

        @if ($card->caseReference)
            <span class="rw-stamp absolute right-3 top-3" title="Número de caso">{{ $card->caseReference }}</span>
        @endif
    </figure>

    <div class="flex flex-1 flex-col gap-4 px-4 pb-4 pt-6">
        <header>
            @if ($card->viaMisionMascota)
                <p class="rw-ours mb-2" title="Según la familia, se reencontraron a partir de una coincidencia en Misión Mascota">
                    <span aria-hidden="true">💜</span> Un reencuentro que empezó acá
                </p>
            @endif
            <h3 class="rw-display text-2xl font-semibold leading-tight">{{ $card->petName }}</h3>
            <p class="rw-muted mt-1 text-sm">
                {{ collect([$card->speciesLabel, $card->genderLabel])->filter()->implode(' · ') }}
            </p>
            @if ($card->place() || $card->reunitedMonth())
                <p class="rw-muted mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                    @if ($card->place())
                        <span class="inline-flex items-center gap-1">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                            {{ $card->place() }}
                        </span>
                    @endif
                    @if ($card->reunitedMonth())
                        <span class="inline-flex items-center gap-1">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                            Reencuentro en {{ $card->reunitedMonth() }}
                        </span>
                    @endif
                </p>
            @endif
        </header>

        @if ($card->hasTimings())
            <x-reunions.journey :card="$card" />
        @endif

        @if ($card->story)
            <div class="text-sm leading-relaxed">
                <p class="rw-ink-soft">{{ $card->storyExcerpt() }}</p>
                @if ($card->hasStoryToRead())
                    <button type="button" class="rw-link mt-1.5 inline-flex items-center gap-1 text-sm font-semibold" @click="$refs.story.showModal()">
                        Leer la historia
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    </button>
                @endif
            </div>
        @endif

        @if ($card->testimonial)
            <blockquote class="rw-quote text-sm">
                <p>“{{ \Illuminate\Support\Str::limit($card->testimonial, 220) }}”</p>
                @if ($card->testimonialAuthor)
                    <footer class="rw-muted mt-1 text-xs not-italic">— {{ $card->testimonialAuthor }}</footer>
                @endif
            </blockquote>
        @endif

        @if ($card->sourceLabel)
            <p class="rw-muted text-xs">
                Según la familia: <span class="rw-ink-soft font-medium">{{ $card->sourceLabel }}</span>
            </p>
        @endif

        <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-dashed pt-3 rw-line">
            @foreach ($kinds as $kind)
                <button type="button"
                        class="rw-react relative"
                        :class="mine.includes('{{ $kind->value }}') && 'is-on'"
                        :aria-pressed="mine.includes('{{ $kind->value }}').toString()"
                        :disabled="busy"
                        @click="toggle('{{ $kind->value }}', $event)"
                        title="{{ $kind->label() }}"
                        aria-label="{{ $kind->label() }}">
                    <span class="rw-react-emoji" aria-hidden="true">{{ $kind->emoji() }}</span>
                    <span class="tabular-nums" x-text="counts['{{ $kind->value }}']">{{ $card->reactions[$kind->value] ?? 0 }}</span>
                </button>
            @endforeach

            {{ $slot }}
        </div>
    </div>

    {{-- Story reader --}}
    @if ($card->story)
        <dialog x-ref="story" class="rw-dialog" aria-label="Historia de {{ $card->petName }}" @click.self="$el.close()">
            <div class="rw-dialog-panel">
                <div class="relative">
                    @if ($card->photoUrl)
                        <img src="{{ $card->photoUrl }}" alt="" class="aspect-[16/9] w-full object-cover" loading="lazy">
                    @else
                        <div class="flex aspect-[16/9] w-full items-center justify-center bg-gradient-to-br from-orange-100 to-rose-100 text-7xl dark:from-orange-950/50 dark:to-rose-950/40" aria-hidden="true">{{ $card->placeholderEmoji() }}</div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent"></div>
                    <form method="dialog" class="absolute right-3 top-3">
                        <button class="dui-btn dui-btn-circle dui-btn-sm border-none bg-black/40 text-white hover:bg-black/60" aria-label="Cerrar historia">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </form>
                    <div class="absolute inset-x-5 bottom-4 text-white">
                        <p class="rw-hand-plain text-xl">¡Volvió a casa!</p>
                        <p class="rw-display text-3xl font-semibold leading-tight">{{ $card->petName }}</p>
                        <p class="text-xs text-white/80">
                            {{ collect([$card->caseReference, $card->place(), $card->reunitedMonth()])->filter()->implode(' · ') }}
                        </p>
                    </div>
                </div>

                <div class="space-y-5 p-5 sm:p-7">
                    <section>
                        <h4 class="rw-eyebrow">La historia, contada por la familia</h4>
                        <p class="rw-story mt-2 whitespace-pre-line">{{ $card->story }}</p>
                    </section>

                    @if ($card->acknowledgements)
                        <section>
                            <h4 class="rw-eyebrow">Agradecimientos</h4>
                            <p class="rw-ink-soft mt-2 whitespace-pre-line text-sm leading-relaxed">{{ $card->acknowledgements }}</p>
                        </section>
                    @endif

                    @if ($card->hasTimings())
                        <section>
                            <h4 class="rw-eyebrow">El camino de vuelta</h4>
                            <div class="mt-2"><x-reunions.journey :card="$card" /></div>
                        </section>
                    @endif

                    <p class="rw-muted border-t border-dashed pt-4 text-xs rw-line">
                        Historia informada por la familia. ¿Seguís buscando? Mantené tu publicación activa y compartila: así empezaron todas estas historias. 💜
                    </p>
                </div>
            </div>
        </dialog>
    @endif
</article>
