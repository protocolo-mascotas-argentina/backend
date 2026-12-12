<a href="{{ $profileUrl() }}"
   class="mm-tile group relative block aspect-square overflow-hidden bg-base-300 focus:outline-none focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-0"
   aria-label="{{ $altText() }}"
   data-mmn="{{ $mmn() }}"
   data-kind="{{ $kind() }}"
   data-kind-label="{{ $kindLabel() }}"
   data-accent="{{ $kindAccent() }}"
   data-name="{{ $name() }}"
   data-species="{{ $speciesEmoji() }}"
   data-gender="{{ $genderText() }}"
   data-gender-emoji="{{ $genderEmoji() }}"
   data-area="{{ $area() }}"
   data-date="{{ $dateLabel() }}"
   data-date-relative="{{ $dateRelative() }}"
   data-date-iso="{{ $dateIso() }}"
   data-date-caption="{{ $dateCaption() }}"
   data-thumb="{{ $thumbnail() }}"
   data-url="{{ $profileUrl() }}"
   data-reward="{{ $offersReward() ? '1' : '' }}">

    <img src="{{ $thumbnail() }}"
         alt="{{ $altText() }}"
         width="300"
         height="300"
         loading="lazy"
         decoding="async"
         class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]">

    @if($recency())
        <span class="pointer-events-none absolute left-1.5 top-1.5 inline-flex items-center rounded-full bg-white/90 px-1.5 py-0.5 text-[10px] font-bold uppercase leading-none tracking-wide text-neutral-900 shadow sm:px-2 sm:py-1 sm:text-[11px]">
            {{ $recency()->label() }}
        </span>
    @endif

    {{-- Always-on post-type dot: the one thing a photo alone cannot tell you. --}}
    <span @class([
        'absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full shadow ring-2 ring-white/80 sm:h-3 sm:w-3',
        'bg-error' => $kind() === 'lost',
        'bg-success' => $kind() === 'found',
        'bg-info' => $kind() === 'seen',
    ])></span>

    @if($velitasLit() > 0 || $networkLit() > 0)
        <span class="pointer-events-none absolute bottom-1.5 left-1.5 z-[1] flex items-center gap-1 transition-transform duration-200 sm:group-hover:-translate-y-11 sm:group-focus-visible:-translate-y-11">
            <x-velitas.flames :count="$velitasLit()" class="shadow" />
            @if($networkLit() > 0)
                <span class="inline-flex items-center gap-0.5 rounded-full bg-sky-700/80 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white shadow" role="img" aria-label="{{ trans_choice('{1} pasó por 1 teléfono|[2,*] pasó por :count teléfonos', $networkLit(), ['count' => $networkLit()]) }}">
                    <span aria-hidden="true">📱</span>{{ $networkLit() }}
                </span>
            @endif
        </span>
    @endif

    {{-- Hover/focus caption, desktop affordance only. --}}
    <span class="pointer-events-none absolute inset-x-0 bottom-0 hidden bg-gradient-to-t from-black/80 via-black/35 to-transparent p-2 pt-8 opacity-0 transition-opacity duration-200 group-hover:opacity-100 group-focus-visible:opacity-100 sm:block">
        <span class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-white">
            <span @class([
                'h-1.5 w-1.5 rounded-full',
                'bg-error' => $kind() === 'lost',
                'bg-success' => $kind() === 'found',
                'bg-info' => $kind() === 'seen',
            ])></span>
            {{ $kindLabel() }}
            <span class="ml-auto font-mono tracking-tight opacity-90">MMN {{ $mmn() }}</span>
        </span>
        <span class="mt-0.5 block truncate text-xs text-white/85">{{ $area() }}</span>
    </span>
</a>
