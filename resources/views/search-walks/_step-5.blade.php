{{-- Step 5: a date, a meeting point, and the group sets off. --}}
<svg viewBox="0 0 320 200" class="h-auto w-full" data-scene data-still="7.4">
    <circle cx="282" cy="40" r="22" class="fill-amber-100 dark:fill-amber-900/30"/>

    <g class="cw-sway-base">
        <rect x="168" y="112" width="5" height="48" rx="2.5" class="fill-stone-300 dark:fill-gray-600"/>
        <circle cx="170" cy="104" r="18" class="fill-emerald-200 dark:fill-emerald-900/70"/>
    </g>
    <g class="cw-sway-base" style="animation-delay: -3s">
        <rect x="118" y="124" width="4" height="36" rx="2" class="fill-stone-300 dark:fill-gray-600"/>
        <circle cx="120" cy="118" r="13" class="fill-emerald-200 dark:fill-emerald-900/70"/>
    </g>

    <rect x="0" y="160" width="320" height="40" class="fill-gray-50 dark:fill-gray-800/40"/>
    <path d="M0 160 H320" class="stroke-gray-300 dark:stroke-gray-600" stroke-width="2"/>
    <path d="M30 172 H270" fill="none" class="stroke-emerald-500 cw-march" stroke-width="2.5" stroke-linecap="round"/>

    {{-- the date --}}
    <g>
        <x-search-walks.appear :from="0.03" :to="0.92" :dur="9" :rise="8"/>
        <rect x="24" y="18" width="72" height="76" rx="10" class="fill-white stroke-gray-200 dark:fill-gray-900 dark:stroke-gray-700"/>
        <path d="M24 28 a10 10 0 0 1 10 -10 h52 a10 10 0 0 1 10 10 v8 h-72 z" class="fill-rose-500"/>
        <text x="60" y="32" text-anchor="middle" font-size="8" font-weight="700" fill="#fff">SÁBADO</text>
        <text x="60" y="68" text-anchor="middle" font-size="26" font-weight="800" class="fill-gray-900 dark:fill-gray-100">10</text>
        <text x="60" y="84" text-anchor="middle" font-size="7.5" class="fill-gray-500 dark:fill-gray-400">10:00 h</text>
    </g>
    <g>
        <x-search-walks.appear :from="0.12" :to="0.92" :dur="9"/>
        <circle cx="92" cy="22" r="9" class="fill-emerald-500 stroke-white dark:stroke-gray-900" stroke-width="2"/>
        <path d="M88 22 l3 3 l5 -6" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    </g>

    {{-- the meeting point --}}
    <path d="M272 160 V96" class="stroke-gray-500 dark:stroke-gray-400" stroke-width="2.5" stroke-linecap="round"/>
    <path d="M273 97 h26 l-6 9 l6 9 h-26 z" class="cw-wave fill-emerald-500"/>
    <rect x="236" y="74" width="72" height="15" rx="7.5" class="fill-gray-900 dark:fill-white"/>
    <text x="272" y="84.5" text-anchor="middle" font-size="7" font-weight="700" class="fill-white dark:fill-gray-900">Punto de encuentro</text>

    {{-- trail --}}
    @foreach ([70, 100, 130, 160, 190, 220] as $index => $x)
        <g>
            <x-search-walks.appear :from="round(0.2 + $index * 0.08, 3)" :to="0.9" :dur="9"/>
            <use href="#cw-footprints" x="{{ $x }}" y="176" width="12" height="12" class="fill-emerald-500/60" transform="rotate(90 {{ $x + 6 }} 182)"/>
        </g>
    @endforeach

    {{-- the group --}}
    <g>
        <animateTransform attributeName="transform" type="translate" dur="9s" repeatCount="indefinite" calcMode="spline"
                          keyTimes="0;.18;.74;1" keySplines="0 0 1 1;.35 0 .45 1;0 0 1 1" values="0 0;0 0;150 0;150 0"/>
        <animate attributeName="opacity" dur="9s" repeatCount="indefinite" keyTimes="0;.16;.2;.9;.95;1" values="0;0;1;1;0;0"/>
        @include('search-walks._walker', ['x' => 4, 'y' => 166, 'scale' => 1, 'color' => 'text-amber-500', 'delay' => 0.3])
        @include('search-walks._walker', ['x' => 36, 'y' => 166, 'scale' => 1.1, 'color' => 'text-rose-500 dark:text-rose-400', 'delay' => 0.1])
        @include('search-walks._walker', ['x' => 68, 'y' => 166, 'scale' => 1.15, 'color' => 'text-emerald-600 dark:text-emerald-400', 'delay' => 0])
        @include('search-walks._walker', ['x' => 100, 'y' => 166, 'scale' => 1, 'color' => 'text-sky-600 dark:text-sky-400', 'delay' => 0.5])
    </g>

    @foreach ([[-14, -26], [0, -34], [14, -26]] as [$dx, $dy])
        <use href="#cw-paw" x="267" y="88" width="10" height="10" class="fill-amber-400" opacity="0">
            <animateTransform attributeName="transform" type="translate" dur="9s" repeatCount="indefinite" calcMode="spline"
                              keyTimes="0;.74;.88;1" keySplines="0 0 1 1;.2 .8 .3 1;0 0 1 1" values="0 0;0 0;{{ $dx }} {{ $dy }};{{ $dx }} {{ $dy }}"/>
            <animate attributeName="opacity" dur="9s" repeatCount="indefinite" keyTimes="0;.74;.77;.9;1" values="0;0;1;0;0"/>
        </use>
    @endforeach
</svg>
