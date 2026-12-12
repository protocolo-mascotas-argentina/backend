{{-- Step 1: the switch goes on, and the case is counted in. --}}
<svg viewBox="0 0 320 200" class="h-auto w-full" data-scene data-still="5.6">
    <circle cx="160" cy="100" r="92" class="fill-emerald-100/60 dark:fill-emerald-900/20"/>

    <rect x="110" y="14" width="100" height="172" rx="16" class="fill-gray-900 dark:fill-black"/>
    <rect x="116" y="22" width="88" height="156" rx="10" class="fill-white dark:fill-gray-800"/>
    <rect x="124" y="32" width="50" height="6" rx="3" class="fill-gray-300 dark:fill-gray-600"/>
    <rect x="124" y="43" width="34" height="4" rx="2" class="fill-gray-200 dark:fill-gray-700"/>
    <rect x="124" y="56" width="72" height="14" rx="4" class="fill-gray-100 dark:fill-gray-700"/>
    <rect x="124" y="76" width="72" height="14" rx="4" class="fill-gray-100 dark:fill-gray-700"/>

    <rect x="122" y="98" width="76" height="30" rx="8" class="fill-emerald-50 stroke-emerald-200 dark:fill-emerald-950/60 dark:stroke-emerald-800"/>
    <text x="128" y="111" font-size="7.5" font-weight="700" class="fill-gray-800 dark:fill-gray-100">Caminatas</text>
    <text x="128" y="120" font-size="6.5" class="fill-gray-500 dark:fill-gray-400">solidarias</text>
    <rect x="171" y="106" width="21" height="12" rx="6" fill="#d1d5db">
        <animate attributeName="fill" dur="7s" repeatCount="indefinite" keyTimes="0;.3;.36;.9;.95;1" values="#d1d5db;#d1d5db;#10b981;#10b981;#d1d5db;#d1d5db"/>
    </rect>
    <circle cx="177" cy="112" r="4.5" fill="#fff">
        <animateTransform attributeName="transform" type="translate" dur="7s" repeatCount="indefinite" calcMode="spline"
                          keyTimes="0;.3;.36;.9;.95;1" keySplines="0 0 1 1;.3 1.4 .5 1;0 0 1 1;.4 0 .6 1;0 0 1 1" values="0 0;0 0;9 0;9 0;0 0;0 0"/>
    </circle>

    {{-- the tap --}}
    <circle cx="182" cy="112" r="6" fill="none" class="stroke-emerald-500" stroke-width="2" opacity="0">
        <animate attributeName="r" dur="7s" repeatCount="indefinite" keyTimes="0;.26;.38;1" values="6;6;18;18"/>
        <animate attributeName="opacity" dur="7s" repeatCount="indefinite" keyTimes="0;.26;.28;.38;1" values="0;0;.9;0;0"/>
    </circle>

    {{-- counted in --}}
    <g>
        <x-search-walks.appear :from="0.4" :to="0.88" :dur="7" :rise="8"/>
        <circle cx="160" cy="154" r="13" class="fill-emerald-500"/>
        <path d="M154 154 l4 4 l8 -8" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
    </g>
    @foreach ([[-34, -18], [34, -20], [-26, 14], [28, 12]] as [$dx, $dy])
        <use href="#cw-paw" x="155" y="149" width="10" height="10" class="fill-emerald-400" opacity="0">
            <animateTransform attributeName="transform" type="translate" dur="7s" repeatCount="indefinite" calcMode="spline"
                              keyTimes="0;.42;.6;1" keySplines="0 0 1 1;.2 .8 .3 1;0 0 1 1" values="0 0;0 0;{{ $dx }} {{ $dy }};{{ $dx }} {{ $dy }}"/>
            <animate attributeName="opacity" dur="7s" repeatCount="indefinite" keyTimes="0;.42;.45;.62;1" values="0;0;1;0;0"/>
        </use>
    @endforeach

    <g>
        <x-search-walks.appear :from="0.5" :to="0.88" :dur="7" :rise="6"/>
        <rect x="216" y="60" width="92" height="22" rx="11" class="fill-white stroke-emerald-200 dark:fill-gray-900 dark:stroke-emerald-800"/>
        <text x="262" y="74.5" text-anchor="middle" font-size="7.5" font-weight="600" class="fill-emerald-700 dark:fill-emerald-300">Te tenemos en cuenta</text>
    </g>
</svg>
