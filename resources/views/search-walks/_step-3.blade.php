{{-- Step 3: a WhatsApp group where families meet and the team sets the rules. --}}
<svg viewBox="0 0 320 200" class="h-auto w-full" data-scene data-still="7">
    <rect x="50" y="10" width="220" height="182" rx="14" class="fill-white stroke-gray-200 dark:fill-gray-900 dark:stroke-gray-700"/>
    <path d="M50 24 a14 14 0 0 1 14 -14 h192 a14 14 0 0 1 14 14 v20 h-220 z" class="fill-emerald-600"/>
    <circle cx="68" cy="27" r="7" class="fill-rose-300 stroke-emerald-600" stroke-width="2"/>
    <circle cx="77" cy="27" r="7" class="fill-sky-300 stroke-emerald-600" stroke-width="2"/>
    <circle cx="86" cy="27" r="7" class="fill-amber-300 stroke-emerald-600" stroke-width="2"/>
    <text x="100" y="25" font-size="8.5" font-weight="700" fill="#fff">Caminata · Tu zona</text>
    <text x="100" y="35" font-size="6.5" fill="#fff" opacity=".8">Ana, Martín, Lucía y 4 más</text>

    <g>
        <x-search-walks.appear :from="0.08" :to="0.9" :dur="9" :rise="6"/>
        <rect x="60" y="52" width="118" height="22" rx="8" class="fill-gray-100 dark:fill-gray-800"/>
        <text x="68" y="66" font-size="7" class="fill-gray-800 dark:fill-gray-100">¡Hola! Soy Ana, busco a Toby</text>
    </g>
    <g>
        <x-search-walks.appear :from="0.18" :to="0.9" :dur="9" :rise="6"/>
        <rect x="150" y="80" width="110" height="22" rx="8" class="fill-emerald-100 dark:fill-emerald-900/60"/>
        <text x="158" y="94" font-size="7" class="fill-gray-800 dark:fill-gray-100">¡Hola! Yo busco a Mora</text>
        <path d="M244 95 l2 2 l4 -4 M248 95 l2 2 l4 -4" fill="none" stroke-width="1.2" stroke-linecap="round" stroke="#9ca3af">
            <animate attributeName="stroke" dur="9s" repeatCount="indefinite" keyTimes="0;.24;.26;1" values="#9ca3af;#9ca3af;#0ea5e9;#0ea5e9"/>
        </path>
    </g>
    <g>
        <x-search-walks.appear :from="0.3" :to="0.9" :dur="9" :rise="6"/>
        <rect x="60" y="108" width="156" height="76" rx="8" class="fill-white stroke-emerald-300 dark:fill-gray-900 dark:stroke-emerald-700"/>
        <text x="68" y="120" font-size="6.5" font-weight="700" class="fill-emerald-600 dark:fill-emerald-400">Misión Mascota</text>
        <text x="68" y="131" font-size="7.5" font-weight="700" class="fill-gray-900 dark:fill-gray-100">Reglas de la caminata</text>
    </g>
    @foreach (['En grupo y de día', 'Encuentro en un lugar público', 'Reportar cada avistamiento'] as $index => $rule)
        <g>
            <x-search-walks.appear :from="round(0.38 + $index * 0.07, 3)" :to="0.9" :dur="9" :rise="4"/>
            <circle cx="72" cy="{{ 143 + $index * 12 }}" r="4" class="fill-emerald-500"/>
            <path d="M70 {{ 143 + $index * 12 }} l1.5 1.5 l3 -3" fill="none" stroke="#fff" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
            <text x="80" y="{{ 145.5 + $index * 12 }}" font-size="6.8" class="fill-gray-700 dark:fill-gray-300">{{ $rule }}</text>
        </g>
    @endforeach

    {{-- someone is typing, right before each message --}}
    @foreach ([[0.0, 64, 'left'], [0.1, 236, 'right'], [0.21, 64, 'left']] as [$at, $x, $side])
        <g>
            <x-search-walks.appear :from="round($at + 0.005, 3)" :to="round($at + 0.03, 3)" :dur="9"/>
            <use href="#cw-dialog" x="{{ $x }}" y="{{ $at > 0.2 ? 112 : ($side === 'left' ? 54 : 82) }}" width="20" height="20" class="{{ $side === 'left' ? 'text-gray-400' : 'text-emerald-500' }}"/>
        </g>
    @endforeach

    {{-- a new group chat --}}
    <g>
        <x-search-walks.appear :from="0.02" :to="0.9" :dur="9"/>
        <g class="cw-ring" style="animation-duration: 2.4s">
            <circle cx="268" cy="14" r="13" class="fill-white dark:fill-gray-900"/>
            <use href="#cw-whatsapp" x="256" y="2" width="24" height="24" class="text-emerald-500"/>
        </g>
    </g>
</svg>
