<div>
    <article class="relative isolate flex flex-col gap-4 lg:flex-row rounded-xl bg-gray-50 dark:bg-gray-800 p-4">
        <div class="flex gap-3 sm:gap-4">
            <a href="{{ route('pet.profile', $petSightseeing->lostPet->petable) }}" target="lost_pet_{{ $petSightseeing->lostPet->petable->id }}" class="group">
                <div class="relative aspect-square w-36 sm:w-48 lg:w-56 shrink-0">
                    <img class="absolute inset-0 h-full w-full rounded-2xl bg-gray-100 dark:bg-gray-700 object-cover border-3 border-red-500 transition-transform duration-200 group-hover:scale-[1.02]" src="{{ $petSightseeing->lostPet->getThumbnailURL() }}" alt="Foto de {{ $petSightseeing->lostPet->pet_name }}">
                    <div class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-gray-900/10 dark:ring-gray-100/10"></div>
                    <span class="absolute top-2 left-2 inline-flex items-center rounded-full bg-red-600 px-2 py-0.5 text-xs font-semibold text-white shadow-sm">Perdido</span>
                </div>
            </a>
            <a href="{{ route('pet.profile', $petSightseeing->seenPet->petable) }}" target="seen_pet_{{ $petSightseeing->seenPet->petable->id }}" class="group">
                <div class="relative aspect-square w-36 sm:w-48 lg:w-56 shrink-0">
                    <img class="absolute inset-0 h-full w-full rounded-2xl bg-gray-100 dark:bg-gray-700 object-cover border-3 border-blue-500 transition-transform duration-200 group-hover:scale-[1.02]" src="{{ $petSightseeing->seenPet->getThumbnailURL() }}" alt="Foto de mascota avistada">
                    <div class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-gray-900/10 dark:ring-gray-100/10"></div>
                    <span class="absolute top-2 left-2 inline-flex items-center rounded-full bg-blue-600 px-2 py-0.5 text-xs font-semibold text-white shadow-sm">Avistado</span>
                </div>
            </a>
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <time datetime="{{ $petSightseeing->updated_at }}" class="text-gray-500 dark:text-gray-400">{{ $petSightseeing->updated_at->diffForHumans() }}</time>
                @php
                    $matchClass = $petSightseeing->match >= config('biz.match-treshold')
                        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'
                        : ($petSightseeing->match >= 60
                            ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300'
                            : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300');
                @endphp
                <span class="inline-flex items-center rounded-full px-2.5 py-1 font-bold {{ $matchClass }}">{{ $petSightseeing->match }}% similar</span>
                <span class="rounded-full bg-gray-100 dark:bg-gray-700 px-2.5 py-1 font-medium text-gray-600 dark:text-gray-300">{{ $petSightseeing->score }} pts</span>
                @if ($petSightseeing->isOwnerDismissed())
                    <span class="rounded-full bg-amber-100 dark:bg-amber-900/30 px-2.5 py-1 font-medium text-amber-800 dark:text-amber-300">Descartado por la familia</span>
                @endif
                <span class="font-mono text-gray-500 dark:text-gray-400">{{ $petSightseeing->reference() }}</span>
            </div>

            <h3 class="mt-2 text-lg font-semibold leading-6 text-gray-900 dark:text-gray-100">
                {{ $petSightseeing->lostPet->pet_name }} <span class="text-gray-400 dark:text-gray-500 font-normal">y avistaje</span>
            </h3>

            <x-community.sighting-credit :seen-pet="$petSightseeing->seenPet" class="mt-1" />

            <div class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-sm text-gray-600 dark:text-gray-300">
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    {{ $petSightseeing->distance }} km
                </div>
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ $petSightseeing->lostPet->lost_at->diffInDays($petSightseeing->seenPet->seen_at) }} días
                </div>
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    {{ $petSightseeing->lostPet->petable->breed ?? 'S/D' }} <span class="text-gray-400 dark:text-gray-500">vs</span> {{ $petSightseeing->seenPet->petable->breed ?? 'S/D' }}
                </div>
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/></svg>
                    {{ $petSightseeing->votes_balance }} votos
                </div>
            </div>

            @if($petSightseeing->seenPet->location)
            <div class="mt-2 flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-blue-400 dark:text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-medium">Zona avistado:</span> {{ $petSightseeing->seenPet->location->friendly_area }}
            </div>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-2">
                @if(! $petSightseeing->isUpVotedBy(auth()->user()))
                <button class="vote-button upvote-button inline-flex items-center gap-x-1.5 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors duration-150" data-pet-sightseeing-id="{{ $petSightseeing->id }}" data-vote-type="upvote">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.633 10.25c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282m0 0h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H5.904m10.598-9.75H14.25M5.904 18.5c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 0 1-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 9.953 4.167 9.5 5 9.5h1.053c.472 0 .745.556.5.96a8.958 8.958 0 0 0-1.302 4.665c0 1.194.232 2.333.654 3.375Z" />
                    </svg>
                    Se parecen
                </button>
                @endif
                @if(! $petSightseeing->isDownVotedBy(auth()->user()))
                <button class="vote-button downvote-button inline-flex items-center gap-x-1.5 rounded-lg bg-gray-200 dark:bg-gray-600 px-3 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors duration-150" data-pet-sightseeing-id="{{ $petSightseeing->id }}" data-vote-type="downvote">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.498 15.25H4.372c-1.026 0-1.945-.694-2.054-1.715a12.137 12.137 0 0 1-.068-1.285c0-2.848.992-5.464 2.649-7.521C5.287 4.247 5.886 4 6.504 4h4.016a4.5 4.5 0 0 1 1.423.23l3.114 1.04a4.5 4.5 0 0 0 1.423.23h1.294M7.498 15.25c.618 0 .991.724.725 1.282A7.471 7.471 0 0 0 7.5 19.75 2.25 2.25 0 0 0 9.75 22a.75.75 0 0 0 .75-.75v-.633c0-.573.11-1.14.322-1.672.304-.76.93-1.33 1.653-1.715a9.04 9.04 0 0 0 2.86-2.4c.498-.634 1.226-1.08 2.032-1.08h.384m-10.253 1.5H9.7m8.075-9.75c.01.05.027.1.05.148.593 1.2.925 2.55.925 3.977 0 1.487-.36 2.89-.999 4.125m.023-8.25c-.076-.365.183-.75.575-.75h.908c.889 0 1.713.518 1.972 1.368.339 1.11.521 2.287.521 3.507 0 1.553-.295 3.036-.831 4.398-.306.774-1.086 1.227-1.918 1.227h-1.053c-.472 0-.745-.556-.5-.96a8.95 8.95 0 0 0 .303-.54" />
                    </svg>
                    No se parecen
                </button>
                @endif
                <a href="{{ route('pet.sightseeings.show', $petSightseeing->id) }}" class="inline-flex items-center gap-x-1.5 rounded-lg bg-indigo-600 dark:bg-indigo-700 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 dark:hover:bg-indigo-600 transition-colors duration-150">
                    Ver informe
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
                @if(config('biz.whatsapp_support_phone'))
                <div x-data="{ revealed: false }">
                    <button
                        x-show="!revealed"
                        x-on:click="revealed = true"
                        class="inline-flex items-center gap-x-1.5 rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 transition-colors duration-150"
                    >
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        Quiero ayudar
                    </button>
                    <a
                        x-show="revealed"
                        x-cloak
                        x-transition
                        href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}?text={{ urlencode('Hola! Quiero ayudar en encontrar y retener a la mascota para el caso de avistaje #' . $petSightseeing->id) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-x-1.5 rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 transition-colors duration-150"
                    >
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        Enviar WhatsApp
                    </a>
                </div>
                @endif
            </div>
        </div>
    </article>
</div>
