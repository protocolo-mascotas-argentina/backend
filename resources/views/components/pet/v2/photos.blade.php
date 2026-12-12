<section id="fotos" data-nav="Fotos" class="post-card dui-card border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading
        title="Fotos adicionales"
        subtitle="Más ángulos ayudan a identificarla y a comparar mejor.">
        <x-slot:icon>
            <svg class="h-5 w-5 text-success" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" /></svg>
        </x-slot:icon>
    </x-pet.v2.heading>

    @if($hasPhotos)
        <div class="mt-4">
            <x-pet-image-gallery :pet="$pet" :images="$images" />
        </div>
    @endif

    @if($canUploadMore)
        <div class="mt-4">
            <x-pet.collapsible-section title="Agregar fotos" :defaultOpen="! $hasPhotos">
                <x-slot:icon><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></x-slot:icon>
                <x-image-uploader :pet-id="$pet->id" :species="$pet->species" />
            </x-pet.collapsible-section>
        </div>
    @endif
</section>
