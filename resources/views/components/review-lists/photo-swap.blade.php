@props([
    'photoUrls',
    'label',
])

{{--
    One side of a pair as a single large photo: a tap cross-fades to the next
    one, so a family keeps both animals in view while going through the photos
    of each, instead of scanning a grid of thumbnails.
--}}
@if (count($photoUrls) > 1)
    <div x-data="{ current: 0, urls: @js($photoUrls) }" {{ $attributes->class('flex flex-col gap-1') }}>
        <button type="button"
                class="relative block aspect-square w-full overflow-hidden rounded-lg bg-base-200"
                @click="current = (current + 1) % urls.length"
                aria-label="Ver la foto siguiente: {{ $label }}">
            @foreach ($photoUrls as $index => $photoUrl)
                <img src="{{ $photoUrl }}" alt="Foto {{ $index + 1 }} de {{ count($photoUrls) }}: {{ $label }}"
                     @class(['absolute inset-0 h-full w-full object-cover motion-safe:transition-opacity motion-safe:duration-300', 'opacity-0' => $index > 0])
                     :class="{ 'opacity-0': current !== {{ $index }} }"
                     :aria-hidden="current !== {{ $index }}"
                     loading="lazy">
            @endforeach

            <span class="absolute bottom-2 right-2 flex items-center gap-1 rounded-full bg-black/60 px-2 py-0.5 text-xs font-semibold text-white"
                  aria-live="polite">
                <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M1 5.25A2.25 2.25 0 013.25 3h13.5A2.25 2.25 0 0119 5.25v9.5A2.25 2.25 0 0116.75 17H3.25A2.25 2.25 0 011 14.75v-9.5zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 00.75-.75v-2.69l-2.22-2.219a.75.75 0 00-1.06 0l-1.91 1.909.47.47a.75.75 0 11-1.06 1.06L6.53 8.091a.75.75 0 00-1.06 0l-2.97 2.97zM12 7a1 1 0 11-2 0 1 1 0 012 0z" clip-rule="evenodd" />
                </svg>
                <span x-text="(current + 1) + '/' + urls.length">1/{{ count($photoUrls) }}</span>
            </span>
        </button>

        <div class="flex flex-wrap items-center justify-between gap-x-2 text-xs text-base-content/60">
            <span>Tocá para ver otra</span>
            <a :href="urls[current]" href="{{ $photoUrls[0] }}" target="_blank" rel="noopener" class="dui-link shrink-0">Ver en grande</a>
        </div>
    </div>
@else
    <a href="{{ $photoUrls[0] }}" target="_blank" rel="noopener" {{ $attributes->class('block') }}>
        <img src="{{ $photoUrls[0] }}" alt="Foto: {{ $label }}" class="aspect-square w-full rounded-lg object-cover" loading="lazy">
    </a>
@endif
