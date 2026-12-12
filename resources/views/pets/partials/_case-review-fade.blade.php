{{--
    A stack of photos that crossfade as `$index` moves, for "Repaso caso por
    caso". The photos are already preloaded, so none is lazy: a lazy one would
    pop in instead of fading. Takes Alpine expressions `$photos` and `$index`, the size to load
    (`$size`: thumb or full) and how the image fits (`$fit`). The parent must
    be `relative`.
--}}
<template x-for="(photo, p) in {{ $photos }}" :key="photo.id ?? p">
    <img :src="photo.{{ $size }}" alt="" decoding="async"
         class="absolute inset-0 h-full w-full {{ $fit }} transition-opacity duration-500 ease-in-out motion-reduce:transition-none"
         :class="p === ({{ $index }}) ? 'opacity-100' : 'opacity-0'">
</template>
@if($dots ?? false)
    <span x-show="{{ $photos }}.length > 1" class="pointer-events-none absolute inset-x-0 bottom-2 flex justify-center gap-1">
        <template x-for="(photo, p) in {{ $photos }}" :key="'dot' + p">
            <span class="h-1.5 w-1.5 rounded-full transition motion-reduce:transition-none" :class="p === ({{ $index }}) ? 'bg-white' : 'bg-white/40'"></span>
        </template>
    </span>
@endif
