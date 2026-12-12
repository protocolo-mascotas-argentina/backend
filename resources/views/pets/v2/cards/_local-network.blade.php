@if(($isOwner ?? false) && $pet->canSeedLocalNetwork())
    <section id="red-local" data-nav="Red Local" class="post-card dui-card gap-3 border border-base-300 bg-base-100 p-4">
        <x-pet.v2.heading
            title="Red Local de tu zona"
            subtitle="Gratis: vecinos que ayudan con misiones chicas." />
        <p class="text-sm text-base-content/70">
            Invitamos a vecinos que ya ayudaron en tu zona y les damos tareas concretas para tu caso, como compartir el aviso o preguntar en veterinarias.
        </p>
        <a href="{{ route('pet.local-network.show', $pet) }}" class="dui-btn dui-btn-success dui-btn-sm">
            Armar mi red local
        </a>
    </section>
@endif
