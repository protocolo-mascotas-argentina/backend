{{-- Nothing to show if the picture could not be built: the report itself is
     already reachable from every place this preview appears. --}}
@if ($imageUrl)
    <figure class="overflow-hidden rounded-xl border border-base-300 bg-base-200">
        @if ($linked)
            <a href="{{ route('pet.matches.show', $petComparison->id) }}"
               aria-label="Ver el informe de la coincidencia {{ $petComparison->reference() }}">
                <img src="{{ $imageUrl }}"
                     alt="Comparativa {{ $petComparison->reference() }}: mascota perdida y mascota encontrada, {{ $petComparison->match }}% de similitud"
                     width="1080" height="1080" loading="lazy"
                     class="w-full transition duration-500 hover:scale-[1.02]">
            </a>
        @else
            <img src="{{ $imageUrl }}"
                 alt="Comparativa {{ $petComparison->reference() }}: mascota perdida y mascota encontrada, {{ $petComparison->match }}% de similitud"
                 width="1080" height="1080" loading="lazy"
                 class="w-full">
        @endif
    </figure>
@endif
