{{-- Las dos publicaciones enfrentadas: es lo primero que mira una familia. --}}
<div class="grid gap-4 sm:grid-cols-2">
    <article class="dui-card overflow-hidden border border-base-300 bg-base-100">
        <div class="relative aspect-square">
            <img src="{{ $matchCase->lostPet?->getThumbnailURL() }}"
                 alt="{{ $matchCase->lostPet?->pet_name }}"
                 class="absolute inset-0 h-full w-full object-cover" loading="lazy">
            <span class="absolute bottom-2 left-2 rounded bg-red-500 px-2 py-0.5 text-xs font-bold text-white">Perdido</span>
        </div>
        <div class="p-4">
            <h3 class="text-lg font-bold">{{ $matchCase->lostPet?->pet_name ?? 'Sin nombre' }}</h3>
            <p class="text-sm text-base-content/70">
                Se perdió el {{ $matchCase->lostPet?->lost_at?->format('d/m/Y') }}
            </p>
            @if ($matchCase->lostPet?->petable)
                <a href="{{ route('pet.profile', $matchCase->lostPet->petable) }}"
                   class="dui-btn dui-btn-ghost dui-btn-sm mt-2">Ver la publicación</a>
            @endif
        </div>
    </article>

    <article class="dui-card overflow-hidden border border-base-300 bg-base-100">
        <div class="relative aspect-square">
            <img src="{{ $matchCase->foundPet?->getThumbnailURL() }}"
                 alt="{{ $matchCase->foundPet?->pet_name }}"
                 class="absolute inset-0 h-full w-full object-cover" loading="lazy">
            <span class="absolute bottom-2 right-2 rounded bg-emerald-500 px-2 py-0.5 text-xs font-bold text-white">Encontrado · en tránsito</span>
        </div>
        <div class="p-4">
            <h3 class="text-lg font-bold">{{ $matchCase->foundPet?->pet_name ?? 'Sin nombre' }}</h3>
            <p class="text-sm text-base-content/70">
                Lo encontraron el {{ $matchCase->foundPet?->found_at?->format('d/m/Y') }}
                y está en tránsito hasta dar con su familia.
            </p>
            @if ($matchCase->foundPet?->petable)
                <a href="{{ route('pet.profile', $matchCase->foundPet->petable) }}"
                   class="dui-btn dui-btn-ghost dui-btn-sm mt-2">Ver la publicación</a>
            @endif
        </div>
    </article>
</div>
