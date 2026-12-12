<a href="{{ $storyUrl() }}"
   class="mm-reunion group flex w-[72px] shrink-0 snap-start flex-col items-center gap-1.5 focus:outline-none sm:w-[88px]"
   aria-label="{{ $altText() }}"
   data-mmn="{{ $mmn() }}"
   data-name="{{ $displayName() }}"
   data-species="{{ $speciesEmoji() }}"
   data-area="{{ $area() }}"
   data-headline="{{ $headline() }}"
   data-when="{{ $reunitedLabel() }}"
   data-story="{{ $story() }}"
   data-full-story="{{ $hasFullStory() ? '1' : '' }}"
   data-testimonial="{{ $testimonial() }}"
   data-testimonial-author="{{ $testimonialAuthor() }}"
   data-thumb="{{ $thumbnail() }}"
   data-helpers-count="{{ $helpersCount() }}"
   data-helpers="{{ json_encode($helperFaces()) }}"
   data-url="{{ $storyUrl() }}">

    {{-- Instagram-style highlight ring: reads as "something happy happened" at a glance. --}}
    <span class="block rounded-full bg-gradient-to-tr from-amber-400 via-pink-500 to-fuchsia-600 p-[2.5px] transition-transform duration-200 group-hover:scale-105 group-focus-visible:ring-2 group-focus-visible:ring-primary group-focus-visible:ring-offset-2 group-focus-visible:ring-offset-base-100">
        <span class="block rounded-full bg-base-100 p-[2px]">
            <img src="{{ $thumbnail() }}"
                 alt=""
                 width="80"
                 height="80"
                 loading="lazy"
                 decoding="async"
                 class="h-[60px] w-[60px] rounded-full bg-base-300 object-cover sm:h-[76px] sm:w-[76px]">
        </span>
    </span>

    <span class="w-full truncate text-center text-[11px] leading-tight sm:text-xs">{{ $displayName() }}</span>
</a>
