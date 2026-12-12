<article class="dui-card w-full overflow-hidden rounded-2xl border border-base-300 bg-base-100">
    {{-- Side-by-side compare --}}
    <div class="relative grid grid-cols-2">
        <a href="{{ route('pet.profile', $comparison->lostPet->petable) }}" class="relative block aspect-square">
            <img src="{{ $comparison->lostPet->getThumbnailURL() }}" alt="{{ $comparison->lostPet->pet_name }}"
                 class="absolute inset-0 h-full w-full object-cover" loading="lazy">
            <span class="absolute bottom-1 left-1 rounded bg-red-500 px-1.5 py-0.5 text-[10px] font-bold text-white">Perdido</span>
        </a>
        <a href="{{ route('pet.profile', $comparison->foundPet->petable) }}" class="relative block aspect-square">
            <img src="{{ $comparison->foundPet->getThumbnailURL() }}" alt="Mascota encontrada"
                 class="absolute inset-0 h-full w-full object-cover" loading="lazy">
            <span class="absolute bottom-1 right-1 rounded bg-emerald-500 px-1.5 py-0.5 text-[10px] font-bold text-white">Encontrado</span>
        </a>

        {{-- Match % badge (center) --}}
        <div class="absolute top-2 left-1/2 -translate-x-1/2 flex flex-col items-center">
            <span class="dui-badge font-extrabold {{ $badgeClass }}">{{ $pct }}%</span>
            <x-comparison.photo-chip :score="$comparison->photoSimilarityScore()" class="dui-badge-sm mt-1" />
        </div>
        {{-- Connector --}}
        <div class="absolute top-1/2 left-1/2 flex h-9 w-9 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-base-100">
            <svg class="h-5 w-5 text-pink-500" fill="currentColor" viewBox="0 0 24 24"><path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z"/></svg>
        </div>
    </div>

    {{-- Meta chips --}}
    <div class="p-3">
        <div class="flex flex-wrap gap-1.5">
            @if($comparison->distance !== null)
                <span class="dui-badge dui-badge-ghost gap-1 text-[11px] font-medium">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                    {{ $comparison->distance }} km
                </span>
            @endif
            @if($streetDays !== null)
                <span class="dui-badge dui-badge-ghost gap-1 text-[11px] font-medium">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                    {{ $streetDays }} d en calle
                </span>
            @endif
            @if($candidateBreed)
                <span class="dui-badge dui-badge-ghost text-[11px] font-medium">
                    {{ $candidateBreed }}
                </span>
            @endif
        </div>

        {{-- Vote row --}}
        <div class="mt-3" x-show="!voted[{{ $comparison->id }}]" x-cloak>
            <div class="grid grid-cols-2 gap-2">
                <button type="button"
                        @click="vote({{ $comparison->id }}, 'up', '{{ route('pet.matches.upvote', $comparison->id) }}')"
                        class="dui-btn dui-btn-sm dui-btn-outline dui-btn-success gap-1.5">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.633 10.5c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H6.633" /></svg>
                    Se parecen
                </button>
                <button type="button"
                        @click="vote({{ $comparison->id }}, 'down', '{{ route('pet.matches.downvote', $comparison->id) }}')"
                        class="dui-btn dui-btn-sm dui-btn-ghost gap-1.5 bg-base-200">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.498 15.25H4.372c-1.026 0-1.945-.694-2.054-1.715a12.137 12.137 0 0 1-.068-1.285c0-2.848.992-5.464 2.649-7.521C5.287 3.746 5.886 3.5 6.504 3.5h4.016a4.5 4.5 0 0 1 1.423.23l3.114 1.04a4.5 4.5 0 0 0 1.423.23h1.294M7.498 15.25c.618 0 .991.724.725 1.282A7.471 7.471 0 0 0 7.5 19.75 2.25 2.25 0 0 0 9.75 22a.75.75 0 0 0 .75-.75v-.633c0-.573.11-1.14.322-1.672.304-.76.93-1.33 1.653-1.715a9.04 9.04 0 0 0 2.86-2.4c.498-.634 1.226-1.08 2.032-1.08h.384" /></svg>
                    No
                </button>
            </div>
        </div>

        {{-- Voted state --}}
        <p x-show="voted[{{ $comparison->id }}] === 'up'" x-cloak class="mt-3 text-center text-sm font-semibold text-success">✓ Marcaste que se parecen</p>
        <p x-show="voted[{{ $comparison->id }}] === 'down'" x-cloak class="mt-3 text-center text-sm font-medium text-base-content/60">Marcaste que no se parecen</p>

        <a href="{{ route('pet.matches.show', $comparison->id) }}"
           class="dui-btn dui-btn-secondary dui-btn-sm dui-btn-block mt-2">
            Ver informe completo
        </a>
    </div>
</article>
