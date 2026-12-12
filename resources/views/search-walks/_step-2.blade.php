{{-- Step 2: the team draws the zone, finds the families in it, and brings you in. --}}
<svg viewBox="0 0 320 200" class="h-auto w-full" data-scene data-still="5.8">
    <g class="fill-stone-100 dark:fill-gray-800">
        @foreach ([8, 60, 112, 164, 216, 268] as $x)
            @foreach ([8, 56, 104, 152] as $y)
                <rect x="{{ $x }}" y="{{ $y }}" width="44" height="40" rx="7"/>
            @endforeach
        @endforeach
    </g>

    <circle cx="160" cy="100" r="0" class="fill-emerald-400/10 stroke-emerald-500" stroke-width="2" stroke-dasharray="6 5">
        <animate attributeName="r" dur="8s" repeatCount="indefinite" calcMode="spline" keyTimes="0;.04;.22;.9;.96;1" keySplines="0 0 1 1;.2 .8 .3 1;0 0 1 1;.6 0 .8 .4;0 0 1 1" values="0;0;74;74;0;0"/>
    </circle>
    <g>
        <x-search-walks.appear :from="0.18" :to="0.9" :dur="8" :rise="4"/>
        <rect x="128" y="14" width="64" height="16" rx="8" class="fill-emerald-600"/>
        <text x="160" y="25" text-anchor="middle" font-size="7.5" font-weight="700" fill="#fff">Tu zona</text>
    </g>

    @foreach ([[116, 70, 'fill-rose-500', 0.26], [198, 62, 'fill-violet-500', 0.32], [208, 128, 'fill-amber-500', 0.38], [114, 132, 'fill-sky-500', 0.44]] as [$x, $y, $fill, $at])
        <path pathLength="1" d="M160 100 L{{ $x }} {{ $y }}" class="stroke-emerald-400" stroke-width="1.6" stroke-dasharray="1" stroke-dashoffset="1" opacity="0">
            <animate attributeName="stroke-dashoffset" dur="8s" repeatCount="indefinite" keyTimes="0;.68;.78;1" values="1;1;0;0"/>
            <animate attributeName="opacity" dur="8s" repeatCount="indefinite" keyTimes="0;.68;.7;.88;.92;1" values="0;0;1;1;0;0"/>
        </path>
        <g>
            <x-search-walks.appear :from="$at" :to="0.88" :dur="8" :rise="6"/>
            <circle cx="{{ $x }}" cy="{{ $y }}" r="13" class="fill-white dark:fill-gray-900"/>
            <use href="#cw-person" x="{{ $x - 9 }}" y="{{ $y - 10 }}" width="18" height="18" class="{{ $fill }}"/>
        </g>
    @endforeach

    {{-- you, joining --}}
    <g>
        <animateTransform attributeName="transform" type="translate" dur="8s" repeatCount="indefinite" calcMode="spline"
                          keyTimes="0;.5;.66;1" keySplines="0 0 1 1;.4 0 .2 1;0 0 1 1" values="128 78;128 78;0 0;0 0"/>
        <x-search-walks.appear :from="0.46" :to="0.88" :dur="8"/>
        <circle cx="160" cy="100" r="12" class="cw-ping fill-emerald-400/50"/>
        <circle cx="160" cy="100" r="16" class="fill-emerald-500"/>
        <use href="#cw-person" x="149" y="88" width="22" height="22" fill="#fff"/>
        <rect x="145" y="120" width="30" height="13" rx="6.5" class="fill-gray-900 dark:fill-white"/>
        <text x="160" y="129.5" text-anchor="middle" font-size="7.5" font-weight="700" class="fill-white dark:fill-gray-900">vos</text>
    </g>

    {{-- you are in --}}
    <g>
        <x-search-walks.appear :from="0.72" :to="0.88" :dur="8" :rise="-8"/>
        <rect x="186" y="160" width="126" height="28" rx="10" class="fill-white stroke-emerald-200 dark:fill-gray-900 dark:stroke-emerald-800"/>
        <circle cx="202" cy="174" r="9" class="fill-emerald-100 dark:fill-emerald-900/60"/>
        <use href="#cw-bell" x="196" y="168" width="12" height="12" class="cw-ring fill-emerald-600 dark:fill-emerald-400"/>
        <text x="216" y="172" font-size="7" font-weight="700" class="fill-gray-900 dark:fill-gray-100">Te sumamos al grupo</text>
        <text x="216" y="181" font-size="6.3" class="fill-gray-500 dark:fill-gray-400">de caminatas de tu zona</text>
    </g>
</svg>
