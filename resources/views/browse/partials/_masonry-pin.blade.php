@php
    /** @var \App\Models\LostPet|\App\Models\FoundPet|\App\Models\SeenPet $pet */
    $kind = $pet->getAttribute('_kind') ?? match(true) {
        $pet instanceof \App\Models\LostPet => 'lost',
        $pet instanceof \App\Models\FoundPet => 'found',
        $pet instanceof \App\Models\SeenPet => 'seen',
        default => 'lost',
    };

    $statusLabel = match($kind) {
        'lost' => 'Se busca',
        'found' => 'Encontrada',
        'seen' => 'Avistada',
    };
    $statusDot = match($kind) {
        'lost' => '#e60023',
        'found' => '#103c25',
        'seen' => '#435ee5',
    };

    $name = trim((string) ($pet->pet_name ?? ''));
    $hasName = $name !== '' && mb_strtolower($name) !== 'sin nombre';

    $thumb = $pet->getThumbnailURL() ?? asset('/storage/site/icons/perro.png');
    $genderEmoji = $pet->petable?->getGenderEmoji() ?? '';
    $genderText = $pet->petable?->getGenderText() ?? '';
    $zone = $pet->location?->friendly_area;
@endphp

<a href="{{ route('pet.profile', $pet->petable_id) }}" class="mm-pin block group">
    <div class="relative overflow-hidden rounded-[16px] bg-[#f6f6f3]">
        <img
            src="{{ $thumb }}"
            alt="{{ $hasName ? $name : 'Mascota MMN '.$pet->petable_id }}"
            class="w-full h-auto block object-cover group-hover:opacity-95 transition-opacity"
            loading="lazy"
        >

        {{-- Status pill (pin-overlay-pill) --}}
        <span class="absolute top-2 left-2 inline-flex items-center gap-1.5 bg-white text-[#000] rounded-full px-3 py-1.5 text-xs font-bold">
            <span class="w-2 h-2 rounded-full" style="background-color: {{ $statusDot }};"></span>
            {{ $statusLabel }}
        </span>


        {{-- MMN pill --}}
        <span class="absolute bottom-2 right-2 bg-white/95 text-[#000] rounded-full px-2.5 py-1 text-[11px] font-bold font-mono tracking-tight">
            MMN&nbsp;{{ $pet->petable_id }}
        </span>
    </div>

    <div class="px-1 pt-2 pb-1">
        @if($hasName)
            <p class="text-[#000] text-sm font-semibold truncate">{{ $name }}</p>
        @else
            <p class="text-[#62625b] text-sm italic truncate">Sin nombre</p>
        @endif

        @if($zone)
            <p class="text-[#62625b] text-xs truncate mt-0.5">📍 {{ $zone }}</p>
        @endif

        @if($genderText)
            <p class="text-[#62625b] text-xs truncate mt-0.5">{{ $genderEmoji }} {{ ucfirst($genderText) }}</p>
        @endif
    </div>
</a>
