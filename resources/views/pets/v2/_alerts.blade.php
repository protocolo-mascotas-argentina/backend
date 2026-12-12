{{-- Cerrar el caso es lo primero que la familia tiene que poder hacer. --}}
<x-pet.reunion-cta :pet="$pet" />

@if($reunited ?? false)
    <x-pet.v2.alert
        type="reunited"
        title="¡Reencuentro!"
        message="Esta mascota ya se reunió con su familia 💕" />
@endif

@if($postStatus === \App\Utils\Enums\PostStatus::DECEASED->value)
    <x-pet.v2.alert type="deceased" title="🌈 Cruzó el Arcoíris">
        <p>Esta mascota cruzó el puente del arcoíris. Su memoria permanece con nosotros.</p>
        <a href="{{ route('pet.memorial', $pet) }}"
           class="dui-btn dui-btn-sm mt-3 h-auto min-h-0 gap-2 border-0 bg-purple-500 py-2.5 px-4 text-white hover:bg-purple-600">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></svg>
            Ver página memorial
        </a>
    </x-pet.v2.alert>
@endif

@if($postStatus === \App\Utils\Enums\PostStatus::DESISTED->value)
    @if($postType === 'found')
        <x-pet.v2.alert
            type="desisted"
            title="Publicación Dada de Baja"
            message="Esta publicación fue dada de baja y ya no está en búsqueda de su familia." />
    @else
        <x-pet.v2.alert
            type="desisted"
            title="Búsqueda Finalizada"
            message="La familia decidió finalizar la búsqueda." />
    @endif
@endif

<x-pet.v2.care-alerts :pet="$pet" :post-model="$postModel" />


@if($expiresCountDown > 0)
    <x-pet.v2.alert
        type="expired"
        title="Publicación Vencida"
        message="Esta publicación venció. La familia puede renovarla para seguir activa." />
@elseif($expiresCountDown > -10)
    <x-pet.v2.alert
        type="expiring"
        title="Por Vencer"
        message="Esta publicación está por vencer pronto." />
@endif

@if($messagesCount > 0 && (($isOwner ?? false) || (auth()->user()?->can('edit pet') ?? false) || (auth()->user()?->can('system') ?? false)))
    <a href="#mensajes" class="block">
        <x-pet.v2.alert
            type="messages"
            title="Hay Mensajes"
            message="Esta publicación tiene mensajes de usuarios que querés revisar." />
    </a>
@endif

@if($pet->hasInvalidPhoto() && ($isOwner ?? false))
    <x-pet.v2.alert type="invalid_photo" title="⚠ Fotos Rechazadas">
        <p>{{ $pet->getPhotoInvalidReason() }}</p>
        <div class="mt-3 flex flex-col gap-2">
            <a href="{{ route('help.photo-guidelines') }}"
               class="dui-btn dui-btn-warning dui-btn-block dui-btn-sm h-auto min-h-0 py-2.5">
                Ver Guía de Fotos
            </a>
            <a href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}?text=Hola,%20necesito%20ayuda%20con%20las%20fotos%20de%20mi%20publicación"
               target="_blank" rel="noopener"
               class="dui-btn dui-btn-block dui-btn-sm h-auto min-h-0 gap-2 border-0 bg-[#25D366] py-2.5 text-white hover:bg-[#1eb954]">
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 0 1 8.413 3.488 11.824 11.824 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 0 0 1.512 5.26l-.999 3.648 3.976-1.607z"/></svg>
                Contactar Soporte
            </a>
        </div>
    </x-pet.v2.alert>
@endif
