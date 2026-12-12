@if(($reunited ?? false) && ($reunitedPet ?? null))
    <section id="reencuentro" data-nav="Reencuentro" class="post-card dui-card border border-base-300 bg-base-100 p-4">
        <x-pet.v2.heading
            title="🎉 La historia del reencuentro"
            subtitle="Un final feliz que suma esperanza a la comunidad." />

        @if($reunitedPet->story)
            <div class="mt-4 rounded-xl bg-pink-500/10 p-4">
                <p class="whitespace-pre-line leading-relaxed text-base-content/80">{{ $reunitedPet->story }}</p>
            </div>
        @endif

        @if($reunitedPet->acknowledgements)
            <div class="mt-3 rounded-xl bg-base-200 p-4">
                <p class="mb-1 text-sm font-semibold text-base-content/60">🙏 Agradecimientos</p>
                <p class="whitespace-pre-line leading-relaxed text-base-content/80">{{ $reunitedPet->acknowledgements }}</p>
            </div>
        @endif

        @if(($reunionHelpersCount ?? 0) > 0)
            <div class="mt-3 flex flex-wrap items-center gap-3 rounded-xl bg-base-200 p-4" data-reunion-helpers>
                @if(($reunionHelpers ?? collect())->isNotEmpty())
                    <x-avatar-stack :faces="$reunionHelpers" :total="$reunionHelpersCount" :size="32" />
                @endif
                <p class="text-sm text-base-content/80">
                    {{ trans_choice('{1} Una persona de la comunidad acompañó esta búsqueda.|[2,*] :count personas de la comunidad acompañaron esta búsqueda.', $reunionHelpersCount) }}
                    <span class="text-base-content/60">Apoyos, comentarios, votos y avistajes: así se vuelve a casa.</span>
                </p>
            </div>
        @endif

        @if($reunitedPet->testimonial && $reunitedPet->testimonial_consent)
            <figure class="mt-3 rounded-xl border-l-4 border-pink-500 bg-pink-500/10 p-4">
                <blockquote class="whitespace-pre-line italic leading-relaxed text-base-content">
                    “{{ $reunitedPet->testimonial }}”
                </blockquote>
                <figcaption class="mt-2 text-sm font-semibold text-base-content/70">
                    — {{ $reunitedPet->testimonial_author ?: 'Una familia' }}
                </figcaption>
            </figure>
        @endif
    </section>
@endif
