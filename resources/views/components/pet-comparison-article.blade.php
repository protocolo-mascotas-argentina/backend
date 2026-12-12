{{-- One coincidence, read as a duel: the lost post on the left, the found one on the right.
     Flat surface, no shadows and no inner rules: the card is told apart from its neighbours
     by its solid background against the page, and its footer by a darker band. --}}
{{-- A coincidence the team already closed is shown desaturated: it stays readable, but it no
     longer competes for attention with the ones that still need a look. --}}
<article @class([
    'group/card flex h-full flex-col overflow-hidden bg-base-100 sm:rounded-2xl',
    'opacity-60 grayscale hover:opacity-100 hover:grayscale-0' => $petComparison->hasClosedCase(),
])>

    {{-- Encabezado: referencia, antigüedad y nivel de coincidencia --}}
    <div class="flex items-start justify-between gap-4 px-3 pb-4 pt-4 sm:px-5">
        <div class="min-w-0">
            <p class="font-mono text-xs font-semibold tracking-wide text-base-content/70">{{ $petComparison->reference() }}</p>
            <time datetime="{{ $petComparison->updated_at }}" class="text-xs text-base-content/60">
                Detectada {{ $petComparison->updated_at->diffForHumans() }}
            </time>
            @if ($petComparison->isOwnerDismissed())
                <p class="dui-badge dui-badge-warning dui-badge-sm mt-1.5">Descartada por la familia</p>
            @endif
            @if ($petComparison->hasClosedCase())
                <p class="dui-badge dui-badge-ghost dui-badge-sm mt-1.5">{{ $petComparison->caseStateLabel() }}</p>
            @endif
        </div>

        <div class="shrink-0 text-right">
            <p class="text-[11px] uppercase tracking-wider text-base-content/60">Coincidencia</p>
            <p class="text-2xl font-bold leading-tight tabular-nums text-primary">{{ $petComparison->match }}<span class="text-base font-semibold">%</span></p>
            <x-comparison.photo-chip :score="$petComparison->photoSimilarityScore()" class="dui-badge-sm mt-1" />
        </div>
    </div>

    {{-- Las dos publicaciones, enfrentadas --}}
    <div class="grid grid-cols-[1fr_auto_1fr] items-stretch gap-2 px-3 sm:gap-4 sm:px-5">
        <a href="{{ route('pet.profile', $petComparison->lostPet->petable) }}"
            target="lost_pet_{{ $petComparison->lostPet->petable->id }}"
            class="group flex flex-col gap-2 rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-error">
            <div class="overflow-hidden rounded-xl bg-base-200">
                <img src="{{ $petComparison->lostPet->getThumbnailURL() }}"
                    alt="Foto de {{ $petComparison->lostPet->pet_name }}, mascota perdida"
                    loading="lazy"
                    class="aspect-square w-full object-cover transition duration-500 group-hover:scale-105">
            </div>
            <div class="min-w-0">
                <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-error">
                    <span class="h-2 w-2 rounded-full bg-error"></span>
                    Perdido
                </p>
                <p class="mt-0.5 truncate font-semibold leading-tight transition group-hover:text-error">{{ $petComparison->lostPet->pet_name }}</p>
                <p class="truncate text-xs text-base-content/60">{{ $petComparison->lostPet->petable->breed }}</p>
            </div>
        </a>

        <div class="flex items-center">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-base-200 text-[10px] font-bold uppercase tracking-wider text-base-content/60">vs</span>
        </div>

        <a href="{{ route('pet.profile', $petComparison->foundPet->petable) }}"
            target="found_pet_{{ $petComparison->foundPet->petable->id }}"
            class="group flex flex-col gap-2 rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-success">
            <div class="overflow-hidden rounded-xl bg-base-200">
                <img src="{{ $petComparison->foundPet->getThumbnailURL() }}"
                    alt="Foto de mascota encontrada"
                    loading="lazy"
                    class="aspect-square w-full object-cover transition duration-500 group-hover:scale-105">
            </div>
            <div class="min-w-0">
                <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-success">
                    <span class="h-2 w-2 rounded-full bg-success"></span>
                    Encontrada
                </p>
                <p class="mt-0.5 truncate font-semibold leading-tight transition group-hover:text-success">{{ $petComparison->foundPet->pet_name ?: 'Sin nombre' }}</p>
                <p class="truncate text-xs text-base-content/60">{{ $petComparison->foundPet->petable->breed }}</p>
            </div>
        </a>
    </div>

    {{-- Datos duros de la comparación --}}
    <div class="mb-4 mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 px-3 text-xs text-base-content/70 sm:px-5">
        <span class="flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4 text-base-content/45">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
            </svg>
            <span class="tabular-nums">{{ $petComparison->distance }} km</span>
        </span>
        @if ($petComparison->streetDays() !== null)
            <span class="flex items-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4 text-base-content/45">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span class="tabular-nums">{{ $petComparison->streetDays() }} días en la calle</span>
            </span>
        @endif
        <span class="flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4 text-base-content/45">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.633 10.25c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282m0 0h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H5.904m10.598-9.75H14.25M5.904 18.5c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 0 1-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 9.953 4.167 9.5 5 9.5h1.053c.472 0 .745.556.5.96a8.958 8.958 0 0 0-1.302 4.665c0 1.194.232 2.333.654 3.375Z" />
            </svg>
            <span class="tabular-nums">{{ $petComparison->votes_balance }} votos</span>
        </span>
    </div>

    {{-- Acciones: votar y abrir el informe completo. Pegadas al fondo de la tarjeta y sobre
         una banda más oscura, para que se lean como el cierre de esta tarjeta y no como el
         inicio de la siguiente. --}}
    <div class="dui-card-actions mt-auto flex flex-col gap-2 bg-base-200 px-3 pb-4 pt-3 dark:bg-base-300 sm:flex-row sm:items-center sm:px-5">
        @if ($petComparison->hasClosedCase())
            <p class="text-xs text-base-content/70">Esta coincidencia ya fue revisada por el equipo.</p>
        @else
            @if (! $petComparison->isUpVotedBy(auth()->user()))
            <button type="button" class="vote-button upvote-button dui-btn dui-btn-sm dui-btn-ghost gap-2 text-success hover:bg-success/10" data-pet-comparison-id="{{ $petComparison->id }}" data-vote-type="upvote">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.633 10.25c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282m0 0h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H5.904m10.598-9.75H14.25M5.904 18.5c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 0 1-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 9.953 4.167 9.5 5 9.5h1.053c.472 0 .745.556.5.96a8.958 8.958 0 0 0-1.302 4.665c0 1.194.232 2.333.654 3.375Z" />
                </svg>
                Se parecen
            </button>
            @endif
            @if (! $petComparison->isDownVotedBy(auth()->user()))
            <button type="button" class="vote-button downvote-button dui-btn dui-btn-sm dui-btn-ghost gap-2 text-base-content/70 hover:bg-error/10 hover:text-error" data-pet-comparison-id="{{ $petComparison->id }}" data-vote-type="downvote">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.498 15.25H4.372c-1.026 0-1.945-.694-2.054-1.715a12.137 12.137 0 0 1-.068-1.285c0-2.848.992-5.464 2.649-7.521C5.287 4.247 5.886 4 6.504 4h4.016a4.5 4.5 0 0 1 1.423.23l3.114 1.04a4.5 4.5 0 0 0 1.423.23h1.294M7.498 15.25c.618 0 .991.724.725 1.282A7.471 7.471 0 0 0 7.5 19.75 2.25 2.25 0 0 0 9.75 22a.75.75 0 0 0 .75-.75v-.633c0-.573.11-1.14.322-1.672.304-.76.93-1.33 1.653-1.715a9.04 9.04 0 0 0 2.86-2.4c.498-.634 1.226-1.08 2.032-1.08h.384m-10.253 1.5H9.7m8.075-9.75c.01.05.027.1.05.148.593 1.2.925 2.55.925 3.977 0 1.487-.36 2.89-.999 4.125m.023-8.25c-.076-.365.183-.75.575-.75h.908c.889 0 1.713.518 1.972 1.368.339 1.11.521 2.287.521 3.507 0 1.553-.295 3.036-.831 4.398-.306.774-1.086 1.227-1.918 1.227h-1.053c-.472 0-.745-.556-.5-.96a8.95 8.95 0 0 0 .303-.54" />
                </svg>
                No se parecen
            </button>
            @endif
        @endif
        <a href="{{ route('pet.matches.show', $petComparison->id) }}"
            aria-label="Ver informe de la coincidencia {{ $petComparison->reference() }}"
            class="dui-btn dui-btn-primary w-full gap-2 sm:ml-auto sm:w-auto">
            Ver informe
            <span class="font-mono text-xs font-normal opacity-80">{{ $petComparison->reference() }}</span>
        </a>
    </div>
</article>
