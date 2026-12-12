{{-- Step 4: the list of every pet in the group travels to every phone. --}}
<svg viewBox="0 0 320 200" class="h-auto w-full" data-scene data-still="6">
    <rect x="30" y="12" width="168" height="176" rx="14" class="fill-white stroke-gray-200 dark:fill-gray-900 dark:stroke-gray-700"/>
    <text x="44" y="33" font-size="8.5" font-weight="700" class="fill-gray-900 dark:fill-gray-100">Mascotas buscadas</text>
    <circle cx="180" cy="30" r="8" class="fill-emerald-500"/>
    <text x="180" y="33" text-anchor="middle" font-size="8" font-weight="700" fill="#fff">4</text>

    @foreach ([
        ['Toby', 'Perdido · 3 cuadras', 'fill-rose-400'],
        ['Mora', 'Perdida · 6 cuadras', 'fill-violet-400'],
        ['Lola', 'En tránsito · la plaza', 'fill-amber-400'],
        ['Simón', 'Perdido · 1 km', 'fill-sky-400'],
    ] as $index => [$name, $meta, $fill])
        <g>
            <x-search-walks.appear :from="round(0.05 + $index * 0.08, 3)" :to="0.9" :dur="8" :rise="8"/>
            <rect x="40" y="{{ 44 + $index * 35 }}" width="148" height="30" rx="8" class="fill-stone-50 dark:fill-gray-800"/>
            <rect x="46" y="{{ 48 + $index * 35 }}" width="22" height="22" rx="6" class="{{ $fill }}"/>
            <use href="#cw-paw" x="51" y="{{ 53 + $index * 35 }}" width="12" height="12" fill="#fff"/>
            <text x="76" y="{{ 58 + $index * 35 }}" font-size="8" font-weight="700" class="fill-gray-900 dark:fill-gray-100">{{ $name }}</text>
            <text x="76" y="{{ 67 + $index * 35 }}" font-size="6.5" class="fill-gray-500 dark:fill-gray-400">{{ $meta }}</text>
        </g>
    @endforeach

    <g>
        <x-search-walks.appear :from="0.42" :to="0.9" :dur="8"/>
        <circle cx="222" cy="100" r="13" class="cw-ping fill-emerald-400/40"/>
        <circle cx="222" cy="100" r="13" class="fill-emerald-500"/>
        <path d="M216 104 l12 -8 M216 104 l12 6" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
        <circle cx="216" cy="104" r="2.6" fill="#fff"/><circle cx="228" cy="96" r="2.6" fill="#fff"/><circle cx="228" cy="110" r="2.6" fill="#fff"/>
    </g>

    @foreach ([[268, 32], [282, 82], [268, 132]] as $index => [$x, $y])
        <rect x="{{ $x }}" y="{{ $y }}" width="24" height="40" rx="5" class="fill-gray-900 dark:fill-black"/>
        <rect x="{{ $x + 3 }}" y="{{ $y + 4 }}" width="18" height="32" rx="3" class="fill-white dark:fill-gray-800">
            <animate attributeName="opacity" dur="8s" repeatCount="indefinite" keyTimes="0;.6;.62;.9;.94;1" values="1;1;0;0;1;1"/>
        </rect>
        <rect x="{{ $x + 3 }}" y="{{ $y + 4 }}" width="18" height="32" rx="3" class="fill-emerald-100 dark:fill-emerald-900" opacity="0">
            <animate attributeName="opacity" dur="8s" repeatCount="indefinite" keyTimes="0;.6;.62;.9;.94;1" values="0;0;1;1;0;0"/>
        </rect>
        <use href="#cw-paw" x="{{ $x + 6 }}" y="{{ $y + 14 }}" width="12" height="12" class="fill-emerald-500" opacity="0">
            <animate attributeName="opacity" dur="8s" repeatCount="indefinite" keyTimes="0;.62;.64;.9;.94;1" values="0;0;1;1;0;0"/>
        </use>
        <rect x="222" y="94" width="14" height="12" rx="2" class="fill-white stroke-emerald-400" opacity="0">
            <animateTransform attributeName="transform" type="translate" dur="8s" repeatCount="indefinite" calcMode="spline"
                              keyTimes="0;{{ 0.48 + $index * 0.03 }};{{ 0.6 + $index * 0.01 }};1" keySplines="0 0 1 1;.4 0 .2 1;0 0 1 1"
                              values="0 0;0 0;{{ $x - 217 }} {{ $y + 14 - 94 }};{{ $x - 217 }} {{ $y + 14 - 94 }}"/>
            <animate attributeName="opacity" dur="8s" repeatCount="indefinite" keyTimes="0;{{ 0.48 + $index * 0.03 }};{{ 0.5 + $index * 0.03 }};{{ 0.6 + $index * 0.01 }};{{ 0.62 + $index * 0.01 }};1" values="0;0;1;1;0;0"/>
        </rect>
    @endforeach
</svg>
