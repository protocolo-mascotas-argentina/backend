@props(['side', 'tone' => 'error'])

{{-- Miniaturas de un lado. Sólo aparecen cuando hay más de una foto: elegir
     el mismo ángulo en ambas publicaciones es lo que hace comparable la cara. --}}
<div class="flex gap-2 overflow-x-auto px-2 py-2 sm:px-3" x-show="photos.{{ $side }}.length > 1" x-cloak>
    <template x-for="(url, index) in photos.{{ $side }}" :key="url">
        <button type="button" @click="pick('{{ $side }}', index)"
                class="h-10 w-10 shrink-0 overflow-hidden rounded-lg border-2 transition sm:h-12 sm:w-12"
                :class="index === indexes.{{ $side }}
                    ? 'border-{{ $tone }}'
                    : 'border-base-300 opacity-60 hover:opacity-100'">
            <img :src="url" alt="" class="h-full w-full object-cover" loading="lazy">
        </button>
    </template>
</div>
