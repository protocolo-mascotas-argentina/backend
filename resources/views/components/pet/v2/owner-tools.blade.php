@if($showCard)
    <section id="gestionar" data-nav="Gestionar" class="post-card dui-card border border-base-300 bg-base-100 p-4">
        <x-pet.v2.heading
            title="Gestioná tu publicación"
            subtitle="Herramientas para el dueño y el equipo del aviso.">
            <x-slot:icon>
                <svg class="h-5 w-5 text-secondary" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
            </x-slot:icon>
        </x-pet.v2.heading>

        {{-- Quick actions --}}
        @if($canEditPet || ($isActive && $canManage) || ($isLostPet && $canManage) || $canReposition || $canAddSighting || $canFullPhotoSearch || $showCaseReview)
            <div class="mt-4 grid grid-cols-3 gap-2">
                @if($canEditPet)
                    <x-pet.v2.tool-tile color="indigo" label="Editar ficha" :href="route('admin.pets.edit', $pet)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($canAddSighting)
                    <x-pet.v2.tool-tile color="emerald" label="Agregar avistamiento" :href="route('admin.pets.sightseeing.create', $pet)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657 13.414 20.9a2 2 0 0 1-2.827 0l-4.244-4.243a8 8 0 1 1 11.314 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($canFullPhotoSearch)
                    <x-pet.v2.tool-tile color="blue" label="Buscar por foto" :href="route('admin.photo-similarity.full', ['pet' => $pet->id])">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($isActive && $canManage)
                    <x-pet.v2.tool-tile color="pink" label="Avisar el reencuentro" :href="route('pet.action.reunited.create', $pet)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($showSearchReport)
                    <x-pet.v2.tool-tile color="purple" label="Estado de la búsqueda" :href="route('pet.search-report.show', $pet)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($showCaseReview)
                    <x-pet.v2.tool-tile color="indigo" label="Repaso caso por caso" :href="route('pet.case-review.show', $pet)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h1.5C5.496 19.5 6 18.996 6 18.375m-3.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-1.5A1.125 1.125 0 0 1 18 18.375M20.625 4.5H3.375m17.25 0c.621 0 1.125.504 1.125 1.125M20.625 4.5h-1.5C18.504 4.5 18 5.004 18 5.625m3.75 0v1.5c0 .621-.504 1.125-1.125 1.125M3.375 4.5c-.621 0-1.125.504-1.125 1.125M3.375 4.5h1.5C5.496 4.5 6 5.004 6 5.625m-3.75 0v1.5c0 .621.504 1.125 1.125 1.125m0 0h1.5m-1.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m1.5-3.75C5.496 8.25 6 7.746 6 7.125v-1.5M4.875 8.25C5.496 8.25 6 8.754 6 9.375v1.5m0-5.25v5.25m0-5.25C6 5.004 6.504 4.5 7.125 4.5h9.75c.621 0 1.125.504 1.125 1.125m1.125 2.625h1.5m-1.5 0A1.125 1.125 0 0 1 18 7.125v-1.5m1.125 2.625c-.621 0-1.125.504-1.125 1.125v1.5m2.625-2.625c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125M18 5.625v5.25M7.125 12h9.75m-9.75 0A1.125 1.125 0 0 1 6 10.875M7.125 12C6.504 12 6 12.504 6 13.125m0-2.25C6 11.496 5.496 12 4.875 12M18 10.875c0 .621-.504 1.125-1.125 1.125M18 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m-12 5.25v-5.25m0 5.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125m-12 0v-1.5c0-.621-.504-1.125-1.125-1.125M18 18.375v-5.25m0 5.25v-1.5c0-.621.504-1.125 1.125-1.125M18 13.125v1.5c0 .621.504 1.125 1.125 1.125M18 13.125c0-.621.504-1.125 1.125-1.125M6 13.125v1.5c0 .621-.504 1.125-1.125 1.125M6 13.125C6 12.504 5.496 12 4.875 12m-1.5 0h1.5m-1.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M19.125 12h1.5m0 0c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h1.5m14.25 0h1.5" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($canReposition)
                    <x-pet.v2.tool-tile color="orange" label="Reposicionar" :href="route('admin.pets.edit-location', $pet->id)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                    </x-pet.v2.tool-tile>
                @endif
            </div>
        @endif

        {{-- Reunions wall --}}
        @if($showReunionsWallToggle)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Muro de reencuentros</p>
            <div class="rounded-xl border border-base-300 p-3">
                @if(session('reunions_wall'))
                    <p class="mb-2 text-sm text-success">{{ session('reunions_wall') }}</p>
                @endif
                <p class="text-sm text-base-content/70">
                    @if($reunionsWallHidden)
                        El reencuentro está oculto del <a href="{{ route('reunions.index') }}" class="dui-link">muro de reencuentros</a>.
                    @else
                        El reencuentro aparece en el <a href="{{ route('reunions.index') }}" class="dui-link">muro de reencuentros</a> de la comunidad, sin datos de contacto ni dirección.
                    @endif
                </p>
                <form method="POST" action="{{ $reunionsWallUrl }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="hidden" value="{{ $reunionsWallHidden ? 0 : 1 }}">
                    <button type="submit" class="dui-btn dui-btn-sm dui-btn-outline">
                        {{ $reunionsWallHidden ? 'Volver a mostrarlo en el muro' : 'No quiero que aparezca en el muro' }}
                    </button>
                </form>
            </div>
        @endif

        {{-- IDM --}}
        @if($showCredentialOffer || $credential)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Identificación</p>
            <div class="grid grid-cols-3 gap-2">
                @if($credential)
                    <x-pet.v2.tool-tile color="indigo" label="Ver el IDM" :href="$credential->publicUrl()">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </x-pet.v2.tool-tile>
                @else
                    <x-pet.v2.tool-tile color="indigo" label="Emitir su IDM" :href="route($pet->species === 'C' ? 'credential-cats.create' : 'credential-dogs.create', ['pet' => $pet->id])">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Z" />
                    </x-pet.v2.tool-tile>
                @endif
            </div>
        @endif

        {{-- Share & documents --}}
        @if((($canEditPet || $canSystem) && $isLostPet) || $canInstagram || $showSearchWalksLetter)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Compartir y difundir</p>
            <div class="grid grid-cols-3 gap-2">
                @if($canEditPet && $isLostPet)
                    <x-pet.v2.tool-tile color="blue" label="Folleto" :href="route('pet.pdf', $pet->id)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($showSearchWalksLetter)
                    <x-pet.v2.tool-tile color="emerald" label="Carta caminatas" :href="route('pet.search-walks.letter', $pet)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($canSystem && $isLostPet)
                    <x-pet.v2.tool-tile color="blue" label="Folleto (previa)" :href="route('pet.pdf.preview', $pet->id)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </x-pet.v2.tool-tile>
                @endif

                @if($canInstagram)
                    <x-pet.v2.tool-tile color="purple" label="Instagram Story" :href="route('admin.pets.instagram-story', $pet)">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                    </x-pet.v2.tool-tile>
                @endif
            </div>
        @endif

        {{-- Image tools (admin) --}}
        @if($canEditPet || $canUploadMedia)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Imagen</p>
            @if($canEditPet)
                <div class="grid grid-cols-3 gap-2">
                    <form method="POST" action="{{ route('pets.rotate', $pet) }}" class="contents">
                        @csrf
                        <x-pet.v2.tool-tile type="submit" color="blue" label="Rotar foto">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </x-pet.v2.tool-tile>
                    </form>

                    <form method="POST" action="{{ route('pets.watermark', $pet) }}" class="contents">
                        @csrf
                        <x-pet.v2.tool-tile type="submit" color="blue" label="Marca de agua">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                        </x-pet.v2.tool-tile>
                    </form>
                </div>
            @endif

            @if($canUploadMedia)
                <div class="mt-2">
                    <x-pet.repair-media-button :pet="$pet" />
                </div>
            @endif
        @endif

        {{-- Tránsito care needs --}}
        @if($showCareFlags)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Adopción y tránsito</p>
            <x-pet.collapsible-section title="Adopción y nuevo tránsito" :defaultOpen="false">
                <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" /></x-slot:icon>
                @include('admin.pets._care-flags')
            </x-pet.collapsible-section>
        @endif

        {{-- Family's reward offer --}}
        @if($showReward)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Recompensa</p>
            <x-pet.collapsible-section title="Ofrecer una recompensa" :defaultOpen="false">
                <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></x-slot:icon>
                @include('pets.v2.partials._reward-offer')
            </x-pet.collapsible-section>
        @endif

        {{-- Caminatas solidarias de búsqueda --}}
        @if($showSearchWalks)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Caminatas solidarias</p>
            <div class="rounded-xl border border-base-300 p-3" id="caminatas">
                @if(session('search_walks'))
                    <p class="mb-2 text-sm text-success">{{ session('search_walks') }}</p>
                @endif
                <p class="text-sm text-base-content/70">
                    @if($searchWalksOptedIn)
                        Te tenemos en cuenta para las caminatas de tu zona: el equipo te va a contactar para coordinar con otras familias que buscan cerca.
                    @else
                        Salí a buscar en grupo con otras familias de tu zona, a varias mascotas en un mismo recorrido.
                    @endif
                    <a href="{{ route('search-walks.index') }}" class="dui-link">¿Qué son las caminatas?</a>
                </p>
                @if($showSearchWalksLetter)
                    <p class="mt-2 text-sm text-base-content/70">
                        Invitá a tu barrio: <a href="{{ route('pet.search-walks.letter', $pet) }}" class="dui-link">imprimí la carta de caminatas</a> y pegala junto a tu folleto en veterinarias y pet shops.
                    </p>
                @else
                    <p class="mt-2 text-xs text-base-content/60">Al sumarte vas a poder imprimir una carta que invita a tu barrio a buscar juntos.</p>
                @endif
                <form method="POST" action="{{ route('pet.search-walks.update', $pet) }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="opted_in" value="{{ $searchWalksOptedIn ? 0 : 1 }}">
                    <button type="submit" class="dui-btn dui-btn-sm {{ $searchWalksOptedIn ? 'dui-btn-outline' : 'dui-btn-success' }}">
                        {{ $searchWalksOptedIn ? 'Ya no quiero participar' : 'Sumarme a las caminatas' }}
                    </button>
                </form>
            </div>
        @endif

        <x-pet.v2.family-panel :pet="$pet" />

        {{-- Sharing with other search platforms --}}
        @if($showExchangeConsent)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Otras plataformas</p>
            <div class="rounded-xl border border-base-300 p-3" id="intercambio">
                @if(session('exchange_consent'))
                    <p class="mb-2 text-sm text-success">{{ session('exchange_consent') }}</p>
                @endif
                <p class="text-sm text-base-content/70">
                    @if($exchangeShared)
                        El caso se comparte con otras plataformas de búsqueda que cumplen el estándar <a href="{{ route('developers.exchange') }}" class="dui-link">MEIDAM-AR</a>: la mascota, la zona aproximada y las fotos del animal. Nunca tus datos de contacto.
                    @else
                        El caso se muestra solo en Misión Mascota. No se comparte con otras plataformas de búsqueda.
                    @endif
                </p>
                <form method="POST" action="{{ route('pet.exchange-consent.update', $pet) }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="shared" value="{{ $exchangeShared ? 0 : 1 }}">
                    <button type="submit" class="dui-btn dui-btn-sm dui-btn-outline">
                        {{ $exchangeShared ? 'No quiero que se comparta' : 'Compartirlo en más lugares' }}
                    </button>
                </form>
            </div>
        @endif

        {{-- Our Instagram account --}}
        @if($showInstagramConsent)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Instagram de Misión Mascota</p>
            <div class="rounded-xl border border-base-300 p-3" id="instagram" data-instagram-consent>
                @if(session('instagram_consent'))
                    <p class="mb-2 text-sm text-success">{{ session('instagram_consent') }}</p>
                @endif
                <form method="POST" action="{{ route('pet.instagram-consent.update', $pet) }}" class="space-y-2" x-data="{ allowed: @js($instagramAllowed) }">
                    @csrf
                    <input type="hidden" name="allowed" value="0">
                    <label class="flex cursor-pointer items-start gap-2 text-sm">
                        <input type="checkbox" name="allowed" value="1" class="dui-checkbox dui-checkbox-sm mt-0.5" x-model="allowed" @checked($instagramAllowed)>
                        <span>Difundir también el caso en el Instagram de Misión Mascota, con las fotos públicas y la zona. Nunca tus datos de contacto. El post puede aparecer además en el perfil de agrupaciones de rescate de tu zona.</span>
                    </label>
                    <input type="hidden" name="mention" value="0">
                    <label class="flex cursor-pointer items-start gap-2 text-sm" :class="{ 'opacity-50': ! allowed }">
                        <input type="checkbox" name="mention" value="1" class="dui-checkbox dui-checkbox-sm mt-0.5" :disabled="! allowed" @checked($instagramMention)>
                        <span>
                            Mencionar mi cuenta de Instagram
                            @if($instagramHandle)
                                ({{ '@'.$instagramHandle }})
                            @endif
                            para que puedan escribirme.
                            @unless($instagramHandle)
                                <span class="block text-xs text-base-content/60">Todavía no cargaste tu cuenta de Instagram en los datos de contacto.</span>
                            @endunless
                        </span>
                    </label>
                    <button type="submit" class="dui-btn dui-btn-sm dui-btn-outline">Guardar</button>
                </form>
            </div>
        @endif

        {{-- Post lifecycle & state --}}
        @if($canManage || $showHuellar)
            <p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Estado de la publicación</p>
            <div class="space-y-3">
                @if($canManage && ! $isDeceased)
                    <x-pet.collapsible-section title="Renovar / Reactivar" :defaultOpen="false">
                        <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></x-slot:icon>
                        @include('admin.pets._renew-post')
                    </x-pet.collapsible-section>
                @endif

                @if($showAdopted)
                    <x-pet.collapsible-section title="Marcar como adoptada" :defaultOpen="false">
                        <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></x-slot:icon>
                        @include('admin.pets._adopted-post')
                    </x-pet.collapsible-section>
                @endif



                @if($showHuellar)
                    <x-pet.collapsible-section title="Huellar" :defaultOpen="false">
                        <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a7.464 7.464 0 0 1-1.15 3.993m1.989 3.559A11.209 11.209 0 0 0 8.25 10.5a3.75 3.75 0 1 1 7.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 0 1-3.6 9.75m6.633-4.596a18.666 18.666 0 0 1-2.485 5.33" /></x-slot:icon>
                        @include('admin.pets._huellar')
                    </x-pet.collapsible-section>
                @endif

                @if($canManage && ! $isDeceased)
                    <x-pet.collapsible-section title="Reportar fallecimiento" :defaultOpen="false">
                        <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></x-slot:icon>
                        @include('admin.pets._deceased-post')
                    </x-pet.collapsible-section>
                @endif
            </div>
        @endif

        {{-- Danger zone --}}
        @if($showDesist)
            <div class="mt-5 rounded-xl border border-error/30 bg-error/5 p-3">
                <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-error">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>
                    Zona de riesgo
                </p>

                <div class="mt-3 space-y-3">
                    @if($showDesist)
                        <x-pet.collapsible-section :title="$desistTitle" :defaultOpen="false">
                            <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></x-slot:icon>
                            @include('admin.pets._desisted-post')
                        </x-pet.collapsible-section>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endif

@can('manage posts')
    <x-pet.v2.checkin-tools :pet="$pet" />
    <x-pet.v2.journey-tools :pet="$pet" />
    <x-pet.web-search-tools :pet="$pet" />
@endcan

@can('generate post seo')
    <x-pet.seo-tools :pet="$pet" />
@endcan

@can('manage social groups')
    <x-pet.v2.outreach-tools :pet="$pet" />
@endcan
