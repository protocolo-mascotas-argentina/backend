<section id="contacto" data-nav="Contacto" class="post-card dui-card border border-base-300 bg-base-100 p-4">
    @if($postType === 'found' || $postType === 'seen')
        <x-pet.v2.heading
            title="¿La reconocés?"
            subtitle="Si es tu mascota o sabés de quién es, escribinos y dejanos un mensaje." />
    @else
        <x-pet.v2.heading
            title="¿Viste a {{ $pet->name }}?"
            subtitle="Cualquier dato ayuda. Escribinos y dejanos un mensaje con la información." />
    @endif

    @if ($pet->partnerCase())
        <div class="mt-4">
            @include('exchange._partner-contact', ['partnerCase' => $pet->partnerCase()])
        </div>
    @else
        <x-pet.v2.contact-cta :whats-app-link="$whatsAppLink" :whats-app-link-ext="$whatsAppLinkExt" :post-type="$postType" />

        <x-contact-unlock.card :post="$postModel" class="mt-4" />

        <div class="mt-4">
            @include('pets._contact', ['contact' => $postModel->contact, 'can_display' => $postModel->shouldDisplayContactInfo()])
        </div>

        @can('manage posts')
            <form method="POST" action="{{ route('admin.pets.contact-via-team', $pet) }}" class="mt-4 flex flex-wrap items-center gap-2 rounded-lg bg-base-200 px-3 py-2 text-xs">
                @csrf
                <span class="flex-1">
                    @if ($postModel->contact_via_team_at)
                        Equipo: las coincidencias <strong>no</strong> ven estos datos (desde {{ $postModel->contact_via_team_at->format('d/m/Y') }}).
                    @else
                        Equipo: las coincidencias confirmadas ven estos datos con un clic.
                    @endif
                </span>
                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">
                    {{ $postModel->contact_via_team_at ? 'Volver a mostrarlos' : 'Solo por el equipo' }}
                </button>
            </form>
        @endcan

        <div class="mt-4 border-t border-base-300 pt-4">
            <x-inbox.post-cta :pet="$pet" :post="$postModel" />
        </div>
    @endif
</section>
