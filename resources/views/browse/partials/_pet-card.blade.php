@php
    /** @var \App\Models\LostPet|\App\Models\FoundPet|\App\Models\SeenPet $pet */
    $eventDate = match(true) {
        isset($pet->lost_at) => $pet->lost_at,
        isset($pet->found_at) => $pet->found_at,
        isset($pet->seen_at) => $pet->seen_at,
        default => $pet->created_at,
    };
    $daysAgo = $eventDate ? (int) $eventDate->diffInDays(now()) : null;
@endphp

<a
    href="{{ route('pet.profile', $pet->petable_id) }}"
    class="group block"
>
    <div class="relative aspect-square overflow-hidden rounded-xl bg-gray-100 dark:bg-gray-700 shadow-sm group-hover:shadow-md transition-shadow">
        {{-- Photo --}}
        <img
            src="{{ $pet->getThumbnailURL() ?? asset('/storage/site/icons/perro.png') }}"
            alt="{{ $pet->pet_name ?? 'Sin nombre' }}"
            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
            loading="lazy"
        >

        {{-- Status badge --}}
        <div class="absolute top-0 left-0 right-0 px-2 py-1 text-center text-xs font-bold uppercase tracking-wide
            @if($condition === 'lost') bg-red-600 text-white
            @elseif($condition === 'found') bg-green-600 text-white
            @else bg-blue-600 text-white
            @endif">
            @if($condition === 'lost') Se Busca
            @elseif($condition === 'found') En Tránsito
            @else Avistado
            @endif
        </div>

        {{-- External source marker --}}
        @if($pet->source instanceof \App\Utils\Enums\Source && $pet->source->isExternal())
            <div class="absolute top-9 right-2">
                <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded-full
                    bg-purple-100/90 dark:bg-purple-900/80 text-purple-800 dark:text-purple-200 border border-purple-300 dark:border-purple-700">
                    {{ $pet->source->label() }}
                </span>
            </div>
        @endif

        {{-- Days ago badge --}}
        @if($daysAgo !== null)
            <div class="absolute bottom-2 right-2">
                <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full border
                    {{ $daysAgo < 30
                        ? 'bg-green-100/90 dark:bg-green-900/80 text-green-800 dark:text-green-200 border-green-300 dark:border-green-700'
                        : 'bg-amber-100/90 dark:bg-amber-900/80 text-amber-800 dark:text-amber-200 border-amber-300 dark:border-amber-700'
                    }}">
                    {{ $daysAgo }}d
                </span>
            </div>
        @endif
    </div>

    {{-- Info --}}
    <div class="mt-2 px-0.5">
        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
            {{ $pet->pet_name ?? 'Sin nombre' }}
        </p>
        <p class="text-xs font-mono text-gray-400 dark:text-gray-500">
            MMN {{ $pet->petable_id }}
        </p>
        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
            @if($pet->petable)
                {{ $pet->petable->getGenderEmoji() }} {{ $pet->petable->getGenderText() }}
                @if($pet->petable->breed)
                    · {{ $pet->petable->breed }}
                @endif
            @endif
        </p>
        @if($pet->location)
            <p class="text-xs text-gray-400 dark:text-gray-500 truncate mt-0.5">
                📍 {{ $pet->location->city ?? $pet->location->state ?? '' }}
                @if($pet->location->state)
                    @if($pet->location->city)
                        , {{ $pet->location->state }}
                    @endif
                @endif
            </p>
        @endif
    </div>
</a>
