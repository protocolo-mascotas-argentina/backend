@if(($canViewPosters ?? false) && ($posterImages ?? collect())->isNotEmpty())
<section id="carteles" data-nav="Carteles" class="post-card dui-card border border-base-300 bg-base-100 p-4"
    x-data="{
        posters: {{ Js::from($posterImages) }},
        deleting: null,
        async remove(id) {
            if (! confirm('¿Eliminar este cartel? Esta acción no se puede deshacer.')) {
                return;
            }
            this.deleting = id;
            try {
                const url = '{{ route('pet.poster.delete', ['pet' => $pet->id, 'media' => 'MEDIA_ID']) }}'.replace('MEDIA_ID', id);
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                });
                if (res.ok) {
                    this.posters = this.posters.filter(p => p.id !== id);
                }
            } finally {
                this.deleting = null;
            }
        },
    }"
    x-show="posters.length > 0">
    <x-pet.v2.heading
        title="Carteles"
        subtitle="Carteles generados con IA. Solo vos y el equipo pueden verlos.">
        <x-slot:icon>
            <svg class="h-5 w-5 text-secondary" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z" /></svg>
        </x-slot:icon>
    </x-pet.v2.heading>

    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
        <template x-for="poster in posters" :key="poster.id">
            <div class="flex flex-col gap-2" :class="deleting === poster.id ? 'opacity-40 pointer-events-none' : ''">
                <a :href="poster.square" target="_blank" rel="noopener"
                   class="block overflow-hidden rounded-xl border border-base-300">
                    <img :src="poster.thumb" :alt="poster.name" class="aspect-square w-full object-cover" loading="lazy">
                </a>
                <div class="flex flex-wrap items-center gap-2">
                    <a :href="poster.square" download
                       class="dui-btn dui-btn-secondary dui-btn-sm gap-1.5">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                        Cuadrado
                    </a>
                    <a x-show="poster.story" :href="poster.story" download
                       class="dui-btn dui-btn-sm gap-1.5 border-0 bg-fuchsia-500 text-white hover:bg-fuchsia-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                        Historia
                    </a>
                    <button type="button" @click="remove(poster.id)"
                            class="dui-btn dui-btn-sm dui-btn-outline dui-btn-error ml-auto gap-1.5">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                        Eliminar
                    </button>
                </div>
            </div>
        </template>
    </div>
</section>
@endif
