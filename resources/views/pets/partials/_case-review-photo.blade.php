{{--
    One side of a full slide in "Repaso caso por caso": the photo filling the
    stage and a strip to switch photos. Takes Alpine expressions: `$photos`
    (the list), `$index` (the selected position), `$label` and `$reference`.
--}}
<figure class="flex min-h-0 flex-col gap-1.5 sm:gap-2">
    <figcaption class="flex items-center justify-between gap-2 text-xs">
        <span class="truncate font-semibold uppercase tracking-wide text-base-content/50" x-text="{{ $label }}"></span>
        <button type="button" x-show="{{ $reference }}" @click="copy({{ $reference }})"
                class="rounded bg-primary/10 px-1.5 py-0.5 font-mono font-bold text-primary hover:bg-primary/20"
                :title="'Copiar ' + {{ $reference }}"
                x-text="copied === {{ $reference }} ? 'Copiado ✓' : {{ $reference }}"></button>
    </figcaption>
    <button type="button" class="relative min-h-0 flex-1 overflow-hidden rounded-xl bg-base-200" @click="openLightbox()">
        @include('pets.partials._case-review-fade', ['photos' => $photos, 'index' => $index, 'size' => 'full', 'fit' => 'object-contain', 'dots' => true])
        <template x-if="!{{ $photos }}.length">
            <span class="absolute inset-0 flex items-center justify-center p-4 text-center text-sm text-base-content/40">Sin foto visible</span>
        </template>
    </button>
    <div class="flex h-8 flex-none gap-1 overflow-x-auto sm:h-11 sm:gap-1.5" x-show="{{ $photos }}.length > 1">
        <template x-for="(photo, p) in {{ $photos }}" :key="p">
            <button type="button" class="h-8 w-8 flex-none sm:h-11 sm:w-11 overflow-hidden rounded-md ring-2 transition motion-reduce:transition-none"
                    :class="p === {{ $index }} ? 'ring-primary' : 'ring-transparent opacity-60 hover:opacity-100'"
                    @click="pickPhoto({{ $side }}, p)">
                <img :src="photo.thumb" alt="" loading="lazy" class="h-full w-full object-cover">
            </button>
        </template>
    </div>
</figure>
