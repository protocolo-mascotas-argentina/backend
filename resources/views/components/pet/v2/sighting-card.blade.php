<article class="dui-card w-full overflow-hidden rounded-2xl border bg-base-100 {{ $isUrgent ? 'border-error/60' : 'border-base-300' }}">
    <a href="{{ route('pet.sightseeings.show', $sighting->id) }}" class="relative block aspect-video bg-base-200">
        @if($sighting->seenPet?->getThumbnailURL())
            <img src="{{ $sighting->seenPet->getThumbnailURL() }}" alt="Mascota avistada"
                 class="absolute inset-0 h-full w-full object-cover" loading="lazy">
        @endif
        <span class="absolute bottom-1 right-1 rounded bg-sky-500 px-1.5 py-0.5 text-[10px] font-bold text-white">Avistado</span>
        <div class="absolute top-2 left-2 flex flex-wrap gap-1">
            @if($isUrgent)
                <span class="dui-badge dui-badge-error font-extrabold">URGENTE</span>
            @endif
            <span class="dui-badge font-extrabold {{ $badgeClass }}">{{ $pct }}%</span>
            <x-comparison.photo-chip :score="$photoScore" />
        </div>
    </a>

    <div class="p-3">
        <x-community.sighting-credit :seen-pet="$sighting->seenPet" class="mb-2" />
        <div class="flex flex-wrap gap-1.5">
            @if($seenAgo)
                <span class="dui-badge dui-badge-ghost gap-1 text-[11px] font-medium">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                    visto {{ $seenAgo }}
                </span>
            @endif
            @if($sighting->distance !== null)
                <span class="dui-badge dui-badge-ghost gap-1 text-[11px] font-medium">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                    {{ $sighting->distance }} km
                </span>
            @endif
            @if($sighting->seenPet?->location?->zone)
                <span class="dui-badge dui-badge-ghost text-[11px] font-medium">{{ $sighting->seenPet->location->zone }}</span>
            @endif
        </div>

        <div class="mt-3" x-show="!voted[{{ $sighting->id }}]" x-cloak>
            <div class="grid grid-cols-2 gap-2">
                <button type="button"
                        @click="vote({{ $sighting->id }}, 'up', '{{ route('pet.sightseeings.upvote', $sighting->id) }}')"
                        class="dui-btn dui-btn-sm dui-btn-outline dui-btn-success">
                    Se parecen
                </button>
                <button type="button"
                        @click="vote({{ $sighting->id }}, 'down', '{{ route('pet.sightseeings.downvote', $sighting->id) }}')"
                        class="dui-btn dui-btn-sm dui-btn-ghost bg-base-200">
                    No
                </button>
            </div>
        </div>

        <p x-show="voted[{{ $sighting->id }}] === 'up'" x-cloak class="mt-3 text-center text-sm font-semibold text-success">✓ Marcaste que se parecen</p>
        <p x-show="voted[{{ $sighting->id }}] === 'down'" x-cloak class="mt-3 text-center text-sm font-medium text-base-content/60">Marcaste que no se parecen</p>

        <a href="{{ route('pet.sightseeings.show', $sighting->id) }}"
           class="dui-btn dui-btn-secondary dui-btn-sm dui-btn-block mt-2">
            Ver avistaje
        </a>
    </div>
</article>
