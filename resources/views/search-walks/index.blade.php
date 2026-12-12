@extends('layouts.landing')

@section('title', 'Caminatas solidarias de búsqueda - Misión Mascota')

@push('head')
<style @cspNonce>
    /* Routes draw themselves: every path uses pathLength="1", so one dash covers it whole. */
    .mm-walks .cw-draw { stroke-dasharray: 1; stroke-dashoffset: 1; transition: stroke-dashoffset 1.8s cubic-bezier(.65,0,.35,1); }
    .mm-walks .is-on .cw-draw { stroke-dashoffset: 0; }

    .mm-walks .cw-pop { opacity: 0; transform: scale(.4); transform-box: fill-box; transform-origin: center; transition: opacity .45s ease, transform .55s cubic-bezier(.34,1.56,.64,1); }
    .mm-walks .is-on .cw-pop { opacity: 1; transform: scale(1); }

    .mm-walks .cw-fade { opacity: 0; transition: opacity .5s ease; }
    .mm-walks .is-on .cw-fade { opacity: 1; }

    .mm-walks .cw-dim { transition: opacity .6s ease; }
    .mm-walks .is-dim .cw-dim { opacity: .15; }

    .mm-walks .cw-reveal { opacity: 0; transform: translateY(24px); transition: opacity .8s ease, transform .8s cubic-bezier(.2,.8,.3,1); }
    .mm-walks .cw-reveal.is-on { opacity: 1; transform: none; }

    /* Walkers */
    @keyframes cw-bob { 0%, 100% { translate: 0 0; } 50% { translate: 0 -2px; } }
    .mm-walks .cw-bob { animation: cw-bob .38s ease-in-out infinite; }
    @keyframes cw-stride { 0%, 100% { rotate: -3deg; } 50% { rotate: 3deg; } }
    .mm-walks .cw-stride { transform-box: fill-box; transform-origin: bottom center; animation: cw-stride .76s ease-in-out infinite; }

    /* Ambient life */
    @keyframes cw-float { 0%, 100% { translate: 0 0; } 50% { translate: 0 -7px; } }
    .mm-walks .cw-float { animation: cw-float 6s ease-in-out infinite; }
    @keyframes cw-sway { 0%, 100% { rotate: -2.5deg; } 50% { rotate: 2.5deg; } }
    .mm-walks .cw-sway { transform-box: fill-box; transform-origin: top center; animation: cw-sway 5s ease-in-out infinite; }
    .mm-walks .cw-sway-base { transform-box: fill-box; transform-origin: bottom center; animation: cw-sway 7s ease-in-out infinite; }
    @keyframes cw-quiet { 0%, 15% { opacity: 1; filter: none; } 30%, 85% { opacity: .35; filter: grayscale(1); } 100% { opacity: 1; filter: none; } }
    .mm-walks .cw-quiet { animation: cw-quiet 10s ease-in-out infinite; }
    @keyframes cw-march { to { stroke-dashoffset: -24; } }
    .mm-walks .cw-march { stroke-dasharray: 2 10; animation: cw-march 1.2s linear infinite; }
    @keyframes cw-ping { 0% { scale: .5; opacity: .8; } 100% { scale: 2.6; opacity: 0; } }
    .mm-walks .cw-ping { transform-box: fill-box; transform-origin: center; animation: cw-ping 2.2s ease-out infinite; }
    @keyframes cw-glow { 0%, 100% { opacity: .35; } 50% { opacity: 1; } }
    .mm-walks .cw-glow { animation: cw-glow 4s ease-in-out infinite; }
    @keyframes cw-scan { 0%, 100% { translate: 0 0; rotate: -8deg; } 50% { translate: 6px -5px; rotate: 8deg; } }
    .mm-walks .cw-scan { transform-box: fill-box; transform-origin: center; animation: cw-scan 1.8s ease-in-out infinite; }
    @keyframes cw-ring { 0%, 100% { rotate: 0deg; } 15%, 45% { rotate: -16deg; } 30%, 60% { rotate: 16deg; } 75% { rotate: 0deg; } }
    .mm-walks .cw-ring { transform-box: fill-box; transform-origin: top center; animation: cw-ring 1.6s ease-in-out infinite; }
    @keyframes cw-wave { 0%, 100% { transform: skewY(0deg); } 50% { transform: skewY(-10deg); } }
    .mm-walks .cw-wave { transform-box: fill-box; transform-origin: left center; animation: cw-wave 1.4s ease-in-out infinite; }

    /* Scenes only play while on screen */
    .mm-walks .cw-scene * { animation-play-state: paused; }
    .mm-walks .is-on .cw-scene * { animation-play-state: running; }

    @media (prefers-reduced-motion: reduce) {
        .mm-walks *, .mm-walks *::before, .mm-walks *::after { animation: none !important; transition: none !important; }
        .mm-walks .cw-walker { display: none; }
    }
</style>
@endpush

@section('content')

@include('landing.header')

<div class="mm-walks overflow-x-clip bg-white text-gray-900 transition-colors duration-300 dark:bg-gray-900 dark:text-gray-100">

    {{-- Shared drawing pieces --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true">
        <defs>
            <symbol id="cw-paw" viewBox="0 0 48 48">
                <path d="M17.5 3.5c1.37 0 2.627.512 3.542 1.458c.915.947 1.458 2.299 1.458 3.93c0 1.623-.536 3.252-1.41 4.485c-.87 1.227-2.13 2.127-3.59 2.127s-2.72-.9-3.59-2.127c-.874-1.233-1.41-2.862-1.41-4.484c0-1.632.543-2.984 1.459-3.931C14.873 4.012 16.13 3.5 17.5 3.5m-11 9c1.37 0 2.627.512 3.542 1.458c.915.947 1.458 2.299 1.458 3.93c0 1.623-.536 3.252-1.41 4.485C9.22 23.6 7.96 24.5 6.5 24.5s-2.72-.9-3.59-2.127C2.036 21.14 1.5 19.51 1.5 17.889c0-1.632.543-2.984 1.459-3.931C3.873 13.012 5.13 12.5 6.5 12.5m17.5 7c-7.124 0-13.026 6.065-14.884 13.67c-.824 3.374.433 6.993 3.533 8.708c2.463 1.364 6.149 2.622 11.35 2.622c5.202 0 8.888-1.258 11.352-2.622c3.099-1.715 4.356-5.334 3.532-8.707C37.026 25.565 31.123 19.5 24 19.5m17.5-7c-1.37 0-2.627.512-3.541 1.458c-.916.947-1.459 2.299-1.459 3.93c0 1.623.536 3.252 1.41 4.485c.87 1.227 2.13 2.127 3.59 2.127s2.72-.9 3.59-2.127c.874-1.233 1.41-2.862 1.41-4.484c0-1.632-.543-2.984-1.458-3.931c-.915-.946-2.172-1.458-3.542-1.458m-11-9c-1.37 0-2.627.512-3.541 1.458c-.916.947-1.459 2.299-1.459 3.93c0 1.623.536 3.252 1.41 4.485c.87 1.227 2.13 2.127 3.59 2.127s2.72-.9 3.59-2.127c.874-1.233 1.41-2.862 1.41-4.484c0-1.632-.543-2.984-1.458-3.931C33.127 4.012 31.87 3.5 30.5 3.5"/>
            </symbol>
            <symbol id="cw-search" viewBox="0 0 24 24">
                <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5">
                    <circle cx="11" cy="11" r="7.25"/>
                    <path d="M7.75 11A3.25 3.25 0 0 1 11 7.75m5.5 8.75L21 21"/>
                </g>
            </symbol>
            <symbol id="cw-bell" viewBox="0 0 12 12">
                <path d="M6 1a4 4 0 0 0-4 4v1.382l-.947 1.894A.5.5 0 0 0 1.5 9h9a.5.5 0 0 0 .447-.724L10 6.382V5a4 4 0 0 0-4-4m0 10.5A2 2 0 0 1 4.063 10h3.874A2 2 0 0 1 6 11.5"/>
            </symbol>
            <symbol id="cw-walk" viewBox="0 0 24 24">
                <circle cx="13" cy="4" r="2" fill="currentColor"/>
                <path fill="currentColor" d="M13.978 12.27c.245.368.611.647 1.031.787l2.675.892l.633-1.896l-2.675-.892l-1.663-2.495a2 2 0 0 0-.769-.679l-1.434-.717a2 2 0 0 0-1.378-.149l-3.193.797a2 2 0 0 0-1.306 1.046l-1.794 3.589l1.789.895l1.794-3.589l2.223-.556l-1.804 8.346l-3.674 2.527l1.133 1.648l3.675-2.528c.421-.29.713-.725.82-1.225l.517-2.388l2.517 1.888l.925 4.625l1.961-.393l-.925-4.627a2 2 0 0 0-.762-1.206l-2.171-1.628l.647-3.885z"/>
            </symbol>
            <symbol id="cw-dialog" viewBox="0 0 24 24">
                <g fill="currentColor">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M13.337 1.25h2.326c1.195 0 2.146 0 2.908.072c.781.075 1.442.23 2.03.591A4.5 4.5 0 0 1 22.087 3.4c.36.588.516 1.249.59 2.03c.073.762.073 1.713.073 2.908v.815c0 .85 0 1.527-.038 2.076c-.038.561-.118 1.043-.305 1.494a4.5 4.5 0 0 1-2.435 2.436c-.38.157-.783.239-1.241.284q-.009.21-.02.398c-.041.596-.126 1.104-.323 1.578a4.75 4.75 0 0 1-2.57 2.57c-.597.248-1.255.32-2.083.347c-.446.014-.73.024-.947.05c-.204.025-.281.058-.323.083c-.046.027-.11.077-.22.23c-.12.165-.256.393-.47.756l-.26.438c-.677 1.144-2.353 1.144-3.03 0l-.26-.438c-.214-.363-.35-.591-.47-.756c-.11-.153-.174-.203-.22-.23c-.042-.025-.119-.058-.323-.083a12 12 0 0 0-.947-.05c-.828-.027-1.486-.1-2.083-.347a4.75 4.75 0 0 1-2.57-2.57c-.197-.474-.282-.982-.322-1.578c-.04-.584-.04-1.304-.04-2.213v-.866c0-1.276 0-2.288.077-3.098c.079-.83.244-1.526.623-2.145A4.75 4.75 0 0 1 3.518 5.95c.619-.38 1.315-.544 2.145-.623q.315-.03.675-.046c.08-.72.24-1.334.575-1.882A4.5 4.5 0 0 1 8.4 1.913c.588-.36 1.249-.516 2.03-.59c.762-.073 1.713-.073 2.907-.073M7.852 5.251l.908-.001h2.478c1.276 0 2.288 0 3.098.077c.83.079 1.526.244 2.145.623a4.75 4.75 0 0 1 1.568 1.568c.38.619.544 1.315.623 2.145c.077.81.077 1.822.077 3.098v1.169a2.5 2.5 0 0 0 .648-.158a3 3 0 0 0 1.624-1.624c.098-.238.16-.537.194-1.022c.034-.492.034-1.117.034-2.001v-.75c0-1.242 0-2.12-.066-2.804c-.064-.671-.184-1.075-.376-1.388a3 3 0 0 0-.99-.99c-.314-.193-.718-.313-1.39-.377c-.682-.065-1.561-.066-2.803-.066h-2.25c-1.242 0-2.121 0-2.804.066c-.671.064-1.075.184-1.389.376a3 3 0 0 0-.99.99c-.16.263-.27.585-.339 1.07m-2.048 1.57c-.72.068-1.16.198-1.503.408a3.25 3.25 0 0 0-1.073 1.073c-.21.343-.34.783-.409 1.503c-.07.73-.07 1.671-.07 2.995v.8c0 .942 0 1.611.036 2.138c.036.52.103.845.211 1.106a3.25 3.25 0 0 0 1.76 1.759c.333.138.764.207 1.556.232l.031.001c.406.013.758.025 1.05.06c.31.038.615.11.904.28c.285.17.491.393.67.64c.167.23.338.519.533.847l.275.465a.25.25 0 0 0 .224.122a.25.25 0 0 0 .224-.122l.275-.465c.194-.328.366-.618.532-.847a2.2 2.2 0 0 1 .67-.64c.29-.17.595-.242.906-.28a13 13 0 0 1 1.049-.06h.03c.793-.026 1.223-.095 1.558-.233a3.25 3.25 0 0 0 1.759-1.76c.108-.26.175-.586.21-1.105c.037-.527.037-1.196.037-2.138v-.8c0-1.324 0-2.264-.07-2.995c-.069-.72-.199-1.16-.409-1.503a3.25 3.25 0 0 0-1.073-1.073c-.343-.21-.783-.34-1.503-.409c-.73-.07-1.671-.07-2.995-.07H8.8c-1.324 0-2.264 0-2.995.07"/>
                    <path d="M7.5 13a1 1 0 1 1-2 0a1 1 0 0 1 2 0m3.5 0a1 1 0 1 1-2 0a1 1 0 0 1 2 0m3.5 0a1 1 0 1 1-2 0a1 1 0 0 1 2 0"/>
                </g>
            </symbol>
            <symbol id="cw-whatsapp" viewBox="0 0 24 24">
                <path fill="currentColor" d="M12.001 2c5.523 0 10 4.477 10 10s-4.477 10-10 10a9.95 9.95 0 0 1-5.03-1.355L2.005 22l1.352-4.968A9.95 9.95 0 0 1 2.001 12c0-5.523 4.477-10 10-10M8.593 7.3l-.2.008a1 1 0 0 0-.372.1a1.3 1.3 0 0 0-.294.228c-.12.113-.188.211-.261.306A2.73 2.73 0 0 0 6.9 9.62c.002.49.13.967.33 1.413c.409.902 1.082 1.857 1.97 2.742c.214.213.424.427.65.626a9.45 9.45 0 0 0 3.84 2.046l.568.087c.185.01.37-.004.556-.013a2 2 0 0 0 .833-.231a5 5 0 0 0 .383-.22q.001.002.125-.09c.135-.1.218-.171.33-.288q.126-.13.21-.302c.078-.163.156-.474.188-.733c.024-.198.017-.306.014-.373c-.004-.107-.093-.218-.19-.265l-.582-.261s-.87-.379-1.402-.621a.5.5 0 0 0-.176-.041a.48.48 0 0 0-.378.127c-.005-.002-.072.055-.795.931a.35.35 0 0 1-.368.13a1.4 1.4 0 0 1-.191-.066c-.124-.052-.167-.072-.252-.108a6 6 0 0 1-1.575-1.003c-.126-.11-.243-.23-.363-.346a6.3 6.3 0 0 1-1.02-1.268l-.059-.095a1 1 0 0 1-.102-.205c-.038-.147.061-.265.061-.265s.243-.266.356-.41c.11-.14.203-.276.263-.373c.118-.19.155-.385.093-.536q-.42-1.026-.868-2.041c-.059-.134-.234-.23-.393-.249q-.081-.01-.162-.016a3 3 0 0 0-.403.004z"/>
            </symbol>
            <symbol id="cw-footprints" viewBox="0 0 24 24">
                <path d="M21 20a3 3 0 0 1-6 0v-1.82q0-.09-.004-.18H21zM9.001 14.18V16a3 3 0 0 1-6 0v-2h6.004q-.004.09-.004.18M16.5 5c1.929 0 3.33 1.071 4.21 2.44c.863 1.345 1.273 3.036 1.29 4.548l-.008.51c-.047 1.144-.295 2-.524 2.748c-.082.267-.158.514-.225.754h-6.591a30 30 0 0 0-.594-1.791C13.566 12.828 13 11.254 13 9.5c0-.948.172-2.023.688-2.896C14.238 5.672 15.172 5 16.5 5M7.501 1c1.328 0 2.262.673 2.812 1.604c.516.873.688 1.948.688 2.896c0 1.754-.566 3.328-1.058 4.709c-.224.628-.43 1.218-.594 1.791H2.758c-.067-.24-.143-.487-.225-.754c-.262-.855-.549-1.85-.532-3.258c.017-1.512.427-3.203 1.291-4.549C4.171 2.071 5.572 1 7.502 1"/>
            </symbol>
            <symbol id="cw-person" viewBox="0 0 24 24">
                <path d="M12 4a4 4 0 0 1 4 4a4 4 0 0 1-4 4a4 4 0 0 1-4-4a4 4 0 0 1 4-4m0 10c4.42 0 8 1.79 8 4v2H4v-2c0-2.21 3.58-4 8-4"/>
            </symbol>
        </defs>
    </svg>

    {{-- ═══════════ Hero ═══════════ --}}
    <section class="relative">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 pb-16 pt-14 sm:px-6 sm:pt-20 lg:grid-cols-2 lg:gap-12 lg:px-8 lg:pb-24">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300">
                    <svg class="h-3.5 w-3.5 fill-current" aria-hidden="true"><use href="#cw-paw"/></svg>
                    Caminatas solidarias de búsqueda
                </p>
                <h1 class="mt-6 text-4xl font-extrabold tracking-tight sm:text-5xl lg:text-[3.4rem] lg:leading-[1.05]">
                    Necesitamos cambiar
                    <span class="text-emerald-600 dark:text-emerald-400">la forma en que buscamos.</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-gray-600 dark:text-gray-300">
                    Pegar carteles y difundir en las redes está bien. Pero cuando se agotan las opciones, hay que volver a la esencia de la búsqueda:
                    <strong class="text-gray-900 dark:text-white">el mundo real</strong>.
                </p>
                <p class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">Buscar en la calle, juntos.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#sumarme" class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900">
                        Quiero sumarme
                    </a>
                    <a href="#como-funciona" class="inline-flex items-center gap-2 rounded-full border border-gray-300 px-6 py-3 font-semibold text-gray-700 transition hover:border-gray-400 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        Cómo funciona
                    </a>
                </div>
            </div>

            {{-- From the screen to the street: the posts go quiet, the group walks, a dog peeks out --}}
            <div class="relative mx-auto w-full max-w-lg lg:max-w-none" aria-hidden="true">
                <svg viewBox="0 0 480 360" class="h-auto w-full" data-scene data-still="6.5">
                    {{-- sky --}}
                    <circle cx="400" cy="74" r="42" class="fill-amber-100 dark:fill-amber-900/30"/>
                    <circle cx="400" cy="74" r="58" class="cw-glow fill-amber-100/50 dark:fill-amber-900/10"/>

                    {{-- houses --}}
                    <g class="fill-stone-100 dark:fill-gray-800">
                        <path d="M196 292 V214 l32 -24 l32 24 V292 z"/>
                        <rect x="266" y="190" width="52" height="102" rx="3"/>
                        <path d="M324 292 V226 l36 -26 l36 26 V292 z"/>
                    </g>
                    <g class="fill-white dark:fill-gray-700">
                        <rect x="216" y="228" width="12" height="14" rx="2"/>
                        <rect x="276" y="204" width="12" height="12" rx="2"/>
                        <rect x="296" y="204" width="12" height="12" rx="2"/>
                        <rect x="296" y="226" width="12" height="12" rx="2"/>
                        <rect x="344" y="238" width="12" height="14" rx="2"/>
                    </g>
                    <rect x="276" y="226" width="12" height="12" rx="2" class="cw-glow fill-amber-200 dark:fill-amber-500/60"/>
                    <rect x="236" y="268" width="14" height="24" rx="2" class="fill-stone-200 dark:fill-gray-700"/>

                    {{-- tree --}}
                    <g class="cw-sway-base">
                        <rect x="418" y="232" width="6" height="60" rx="3" class="fill-stone-300 dark:fill-gray-600"/>
                        <circle cx="421" cy="222" r="24" class="fill-emerald-200 dark:fill-emerald-900/70"/>
                        <circle cx="406" cy="236" r="15" class="fill-emerald-200 dark:fill-emerald-900/70"/>
                    </g>

                    {{-- street, fading out at both ends --}}
                    <defs>
                        <linearGradient id="cw-street-fade" x1="0" x2="1" y1="0" y2="0">
                            <stop offset="0" stop-color="#fff" stop-opacity="0"/>
                            <stop offset=".12" stop-color="#fff"/>
                            <stop offset=".88" stop-color="#fff"/>
                            <stop offset="1" stop-color="#fff" stop-opacity="0"/>
                        </linearGradient>
                        <mask id="cw-street-mask"><rect x="0" y="280" width="480" height="80" fill="url(#cw-street-fade)"/></mask>
                    </defs>
                    <g mask="url(#cw-street-mask)">
                        <rect x="0" y="292" width="480" height="68" class="fill-gray-50 dark:fill-gray-800/40"/>
                        <path d="M0 292 H480" class="stroke-gray-300 dark:stroke-gray-600" stroke-width="2"/>
                        <path d="M0 330 H480" class="stroke-gray-200 dark:stroke-gray-700" stroke-width="3" stroke-dasharray="18 14"/>
                    </g>

                    {{-- lamp post with a poster --}}
                    <g class="text-gray-300 dark:text-gray-600">
                        <path d="M164 292 V112 q0 -12 12 -12 h18" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
                        <path d="M188 100 h22 l-5 10 h-12 z" fill="currentColor"/>
                    </g>
                    <path d="M199 112 l-14 34 h28 z" class="cw-glow fill-amber-100/70 dark:fill-amber-400/10"/>
                    <g class="cw-sway">
                        <rect x="140" y="150" width="48" height="62" rx="3" class="fill-white stroke-gray-300 dark:fill-gray-800 dark:stroke-gray-600" stroke-width="1.5"/>
                        <rect x="146" y="156" width="36" height="24" rx="2" class="fill-amber-100 dark:fill-amber-900/40"/>
                        <use href="#cw-paw" x="156" y="160" width="16" height="16" class="fill-amber-500"/>
                        <rect x="146" y="185" width="36" height="4" rx="2" class="fill-gray-300 dark:fill-gray-600"/>
                        <rect x="146" y="193" width="24" height="4" rx="2" class="fill-gray-200 dark:fill-gray-700"/>
                        <rect x="146" y="201" width="30" height="4" rx="2" class="fill-gray-200 dark:fill-gray-700"/>
                    </g>

                    {{-- the phone: posts go quiet --}}
                    <g class="cw-float">
                        <rect x="22" y="40" width="98" height="176" rx="16" class="fill-gray-900 dark:fill-black"/>
                        <rect x="28" y="48" width="86" height="160" rx="11" class="fill-white dark:fill-gray-800"/>
                        @foreach ([0, 1, 2] as $i)
                            <g class="cw-quiet" style="animation-delay: {{ $i * 0.8 }}s">
                                <rect x="35" y="{{ 57 + $i * 44 }}" width="72" height="36" rx="7" class="fill-gray-100 dark:fill-gray-700"/>
                                <rect x="40" y="{{ 62 + $i * 44 }}" width="18" height="18" rx="4" class="fill-rose-300 dark:fill-rose-800"/>
                                <rect x="63" y="{{ 64 + $i * 44 }}" width="36" height="4" rx="2" class="fill-gray-300 dark:fill-gray-500"/>
                                <rect x="63" y="{{ 72 + $i * 44 }}" width="24" height="4" rx="2" class="fill-gray-200 dark:fill-gray-600"/>
                                <path d="M42 {{ 86 + $i * 44 }} h10 M58 {{ 86 + $i * 44 }} h10" class="stroke-gray-300 dark:stroke-gray-500" stroke-width="2" stroke-linecap="round"/>
                            </g>
                        @endforeach
                        <g>
                            <x-search-walks.appear :from="0.3" :to="0.82" :dur="10" :rise="4"/>
                            <rect x="36" y="190" width="70" height="13" rx="6.5" class="fill-gray-800 dark:fill-gray-200"/>
                            <use href="#cw-bell" x="41" y="192.5" width="8" height="8" class="fill-gray-400 dark:fill-gray-500"/>
                            <text x="76" y="199.5" text-anchor="middle" font-size="7.5" font-weight="600" class="fill-white dark:fill-gray-900">Sin novedades</text>
                        </g>
                    </g>

                    {{-- the way out --}}
                    <path d="M120 150 C150 150 132 260 92 286" fill="none" class="stroke-emerald-500 cw-march" stroke-width="2.5" stroke-linecap="round"/>

                    {{-- footprints left by the group --}}
                    @foreach ([96, 124, 152, 180, 208, 236] as $index => $x)
                        <g>
                            <x-search-walks.appear :from="round(0.08 + $index * 0.08, 3)" :to="0.86" :dur="10"/>
                            <use href="#cw-footprints" x="{{ $x }}" y="302" width="13" height="13" class="fill-emerald-500/60 dark:fill-emerald-400/60" transform="rotate(90 {{ $x + 6.5 }} 308.5)"/>
                        </g>
                    @endforeach

                    {{-- the dog behind the car, peeking --}}
                    <g>
                        <animateTransform attributeName="transform" type="translate" dur="10s" repeatCount="indefinite" calcMode="spline"
                                          keyTimes="0;.56;.62;.88;.93;1" keySplines="0 0 1 1;.2 .8 .3 1;0 0 1 1;.6 0 .8 .2;0 0 1 1"
                                          values="0 22;0 22;0 0;0 0;0 22;0 22"/>
                        <path d="M442 248 l-4 -12 l9 6 z M462 248 l4 -12 l-9 6 z" class="fill-amber-700 dark:fill-amber-600"/>
                        <circle cx="452" cy="254" r="10" class="fill-amber-500"/>
                        <circle cx="448" cy="252" r="1.6" class="fill-gray-900"/>
                        <circle cx="456" cy="252" r="1.6" class="fill-gray-900"/>
                        <ellipse cx="452" cy="258" rx="2.4" ry="1.6" class="fill-gray-900"/>
                    </g>

                    {{-- parked car --}}
                    <g>
                        <path d="M374 264 l10 -22 h44 l12 22 z" class="fill-sky-300 dark:fill-sky-700"/>
                        <path d="M386 261 l7 -15 h12 v15 z M410 261 v-15 h14 l8 15 z" class="fill-white/80 dark:fill-sky-200/40"/>
                        <rect x="352" y="262" width="118" height="26" rx="9" class="fill-sky-400 dark:fill-sky-600"/>
                        <circle cx="380" cy="290" r="10" class="fill-gray-700 dark:fill-gray-950"/>
                        <circle cx="442" cy="290" r="10" class="fill-gray-700 dark:fill-gray-950"/>
                        <circle cx="380" cy="290" r="4" class="fill-gray-300"/>
                        <circle cx="442" cy="290" r="4" class="fill-gray-300"/>
                    </g>

                    {{-- someone spotted it --}}
                    <g>
                        <x-search-walks.appear :from="0.6" :to="0.86" :dur="10" :rise="6"/>
                        <circle cx="452" cy="222" r="11" class="fill-white stroke-amber-400 dark:fill-gray-900" stroke-width="2"/>
                        <text x="452" y="227" text-anchor="middle" font-size="14" font-weight="800" class="fill-amber-500">!</text>
                    </g>

                    {{-- the group walking --}}
                    <g>
                        <animateTransform attributeName="transform" type="translate" dur="10s" repeatCount="indefinite" calcMode="spline"
                                          keyTimes="0;.06;.56;1" keySplines="0 0 1 1;.35 0 .45 1;0 0 1 1"
                                          values="0 0;0 0;182 0;182 0"/>
                        <animate attributeName="opacity" dur="10s" repeatCount="indefinite" keyTimes="0;.06;.88;.94;1" values="0;1;1;0;0"/>
                        @include('search-walks._walker', ['x' => 52, 'y' => 292, 'scale' => 1.2, 'color' => 'text-sky-600 dark:text-sky-400', 'delay' => 0.2])
                        @include('search-walks._walker', ['x' => 92, 'y' => 292, 'scale' => 1.35, 'color' => 'text-emerald-600 dark:text-emerald-400', 'delay' => 0])
                        @include('search-walks._walker', ['x' => 132, 'y' => 292, 'scale' => 1.2, 'color' => 'text-rose-500 dark:text-rose-400', 'delay' => 0.45])
                        <g class="cw-scan">
                            <circle cx="160" cy="216" r="13" class="fill-white/90 stroke-emerald-500 dark:fill-gray-900/90" stroke-width="2"/>
                            <use href="#cw-search" x="150" y="206" width="20" height="20" class="text-emerald-600 dark:text-emerald-400"/>
                        </g>
                    </g>
                </svg>
            </div>
        </div>
    </section>

    {{-- ═══════════ The map tells the story ═══════════ --}}
    <section class="border-y border-gray-100 bg-stone-50 dark:border-gray-800 dark:bg-gray-950/40"
             x-data="searchWalksMap()">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-24">

            {{-- Map --}}
            <div class="sticky top-16 z-10 -mx-4 bg-stone-50/95 px-4 py-3 backdrop-blur dark:bg-gray-950/90 sm:mx-0 sm:px-0 lg:top-28 lg:self-start lg:bg-transparent lg:py-0 lg:backdrop-blur-none lg:dark:bg-transparent" aria-hidden="true">
                <div class="mx-auto max-h-[30vh] max-w-[30vh] lg:max-h-none lg:max-w-none">
                    <svg viewBox="0 0 400 400" class="h-auto w-full rounded-3xl bg-white shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">
                        {{-- blocks --}}
                        <g class="fill-stone-100 dark:fill-gray-800">
                            @foreach ([20, 120, 220, 320] as $x)
                                @foreach ([20, 120, 220, 320] as $y)
                                    <rect x="{{ $x }}" y="{{ $y }}" width="70" height="70" rx="10"/>
                                @endforeach
                            @endforeach
                        </g>
                        <g class="fill-stone-200/70 dark:fill-gray-700/60">
                            @foreach ([[32, 32], [58, 50], [132, 236], [150, 260], [332, 132], [356, 150], [40, 340], [250, 340], [270, 360], [140, 40]] as [$x, $y])
                                <rect x="{{ $x }}" y="{{ $y }}" width="16" height="14" rx="3"/>
                            @endforeach
                        </g>
                        {{-- the plaza where groups meet --}}
                        <rect x="220" y="120" width="70" height="70" rx="10" class="fill-emerald-50 dark:fill-emerald-950/50"/>
                        <g class="cw-sway-base"><circle cx="240" cy="142" r="9" class="fill-emerald-200 dark:fill-emerald-900"/></g>
                        <g class="cw-sway-base" style="animation-delay: -2s"><circle cx="270" cy="168" r="7" class="fill-emerald-200 dark:fill-emerald-900"/></g>
                        <g class="cw-sway-base" style="animation-delay: -4s"><circle cx="270" cy="136" r="5" class="fill-emerald-200 dark:fill-emerald-900"/></g>

                        {{-- Chapter 1: one family, a long walk --}}
                        <g :class="{ 'is-on': chapter >= 1, 'is-dim': chapter >= 2 }">
                            <path pathLength="1" d="M105 30 V205 H205 V305 H350 V335" fill="none" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" class="cw-draw cw-dim stroke-rose-400"/>
                            <g class="cw-pop cw-dim" style="transition-delay: 1.7s">
                                <circle cx="350" cy="350" r="12" class="cw-ping fill-amber-300/60"/>
                                <circle cx="350" cy="350" r="15" class="fill-amber-100 dark:fill-amber-900/60"/>
                                <use href="#cw-paw" x="341" y="341" width="18" height="18" class="fill-amber-500"/>
                            </g>
                            <g class="cw-fade cw-dim cw-walker">
                                <g>
                                    <animateMotion id="cw-motion-1" begin="indefinite" dur="1.8s" fill="freeze" calcMode="spline" keyTimes="0;1" keySplines=".65 0 .35 1" path="M105 30 V205 H205 V305 H350 V335"/>
                                    <circle r="12" class="fill-rose-500 stroke-white dark:stroke-gray-900" stroke-width="3"/>
                                    <use href="#cw-search" x="-7" y="-7" width="14" height="14" class="text-white"/>
                                </g>
                            </g>
                        </g>

                        {{-- Chapter 2: several families head to the same plaza --}}
                        <g :class="{ 'is-on': chapter >= 2, 'is-dim': chapter >= 3 }">
                            @foreach ([
                                ['M30 105 H205 V155 H220', 'stroke-sky-400', 'fill-sky-500', 0],
                                ['M370 30 V105 H255 V120', 'stroke-violet-400', 'fill-violet-500', 0.25],
                                ['M370 370 V205 H255 V190', 'stroke-amber-400', 'fill-amber-500', 0.5],
                            ] as $index => [$route, $stroke, $fill, $delay])
                                <path pathLength="1" d="{{ $route }}" fill="none" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" class="cw-draw cw-dim {{ $stroke }}" style="transition-delay: {{ $delay }}s"/>
                                <g class="cw-fade cw-dim cw-walker" style="transition-delay: {{ $delay }}s">
                                    <circle r="7" class="{{ $fill }} stroke-white dark:stroke-gray-900" stroke-width="3">
                                        <animateMotion @if ($index === 0) id="cw-motion-2" begin="indefinite" @else begin="cw-motion-2.begin+{{ $delay }}s" @endif
                                                       dur="1.8s" fill="freeze" calcMode="spline" keyTimes="0;1" keySplines=".65 0 .35 1" path="{{ $route }}"/>
                                    </circle>
                                </g>
                            @endforeach
                            <g class="cw-pop" style="transition-delay: 2.1s">
                                <circle cx="255" cy="155" r="18" class="cw-ping fill-emerald-400/40"/>
                                <circle cx="255" cy="155" r="22" class="fill-emerald-500/15"/>
                                <use href="#cw-person" x="239" y="139" width="32" height="32" class="fill-emerald-600 dark:fill-emerald-400"/>
                            </g>
                        </g>

                        {{-- Chapter 3: one route, many pets, many eyes --}}
                        <g :class="{ 'is-on': chapter >= 3 }">
                            <path pathLength="1" d="M255 190 V205 H305 V305 H105 V105 H205 V155 H220" fill="none" stroke-width="22" stroke-linecap="round" stroke-linejoin="round" class="cw-draw stroke-emerald-400/20"/>
                            <path pathLength="1" d="M255 190 V205 H305 V305 H105 V105 H205 V155 H220" fill="none" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" class="cw-draw stroke-emerald-500"/>
                            @foreach ([0, 1.75, 3.5, 5.25] as $index => $offset)
                                <g class="cw-fade cw-walker" style="transition-delay: {{ max(1.8, $offset + 0.1) }}s">
                                    <circle r="6" class="fill-emerald-600 stroke-white dark:fill-emerald-400 dark:stroke-gray-900" stroke-width="2.5">
                                        <animateMotion @if ($index === 0) id="cw-motion-3" begin="indefinite" @else begin="cw-motion-3.begin+{{ $offset }}s" @endif
                                                       dur="7s" repeatCount="indefinite" path="M220 155 H205 V105 H105 V305 H305 V205 H255 V155 H220"/>
                                    </circle>
                                </g>
                            @endforeach
                            @foreach ([
                                [305, 255, 'stroke-rose-400', 'fill-rose-500', 1.0],
                                [205, 305, 'stroke-sky-400', 'fill-sky-500', 1.3],
                                [105, 205, 'stroke-violet-400', 'fill-violet-500', 1.6],
                                [155, 105, 'stroke-amber-400', 'fill-amber-500', 1.9],
                            ] as [$x, $y, $ring, $paw, $delay])
                                <g class="cw-pop" style="transition-delay: {{ $delay }}s">
                                    <circle cx="{{ $x }}" cy="{{ $y }}" r="14" class="cw-ping fill-emerald-300/40" style="animation-delay: {{ $delay }}s"/>
                                    <circle cx="{{ $x }}" cy="{{ $y }}" r="16" class="fill-white dark:fill-gray-900 {{ $ring }}" stroke-width="3"/>
                                    <use href="#cw-paw" x="{{ $x - 9 }}" y="{{ $y - 9 }}" width="18" height="18" class="{{ $paw }}"/>
                                </g>
                            @endforeach
                        </g>
                    </svg>
                </div>
            </div>

            {{-- Chapters --}}
            <div>
                @foreach ([
                    1 => ['El mundo real', 'Muchas de las mascotas que no aparecen por publicaciones son vistas en la calle.', 'Y casi siempre gracias a caminatas que cubren bien una zona: recorrer cuadra por cuadra, mirar debajo de los autos, preguntar en cada esquina.'],
                    2 => ['En compañía', 'Caminar rinde más acompañado.', 'Se hace más ameno y, con más personas ayudando, se cubren más cuadras. En tu zona hay otras familias que también están buscando a su mascota.'],
                    3 => ['Un recorrido, muchas mascotas', 'Todos pueden organizarse para buscar a varias mascotas en un mismo recorrido.', 'Aprovechando miradas y energía: cada persona que camina lleva las fotos de todas.'],
                ] as $number => [$eyebrow, $title, $body])
                    <article class="flex min-h-[60vh] items-center pt-28 lg:min-h-[70vh] lg:pt-0"
                             x-data="{ seen: false }"
                             x-init="new IntersectionObserver(([e]) => { if (e.isIntersecting) { seen = true; chapter = Math.max(chapter, {{ $number }}); } else if (e.boundingClientRect.top > 0 && chapter >= {{ $number }}) { chapter = {{ $number - 1 }}; } }, { rootMargin: '-50% 0px -45% 0px' }).observe($el)">
                        <div class="cw-reveal" :class="{ 'is-on': seen }">
                            <p class="text-sm font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">{{ $eyebrow }}</p>
                            <h2 class="mt-3 text-2xl font-bold leading-snug sm:text-3xl">{{ $title }}</h2>
                            <p class="mt-4 text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ $body }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════ How it works: five steps ═══════════ --}}
    <section id="como-funciona" class="scroll-mt-20 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Cómo funciona</p>
                <h2 class="mt-3 text-3xl font-bold sm:text-4xl">De la publicación a la vereda, en cinco pasos</h2>
                <p class="mt-4 text-lg text-gray-600 dark:text-gray-300">El equipo de Misión Mascota coordina el armado de grupos zonales y establece las pautas de acción.</p>
            </div>

            <ol class="relative mt-16" x-data="{ progress: 0 }"
                x-init="const update = () => { const r = $el.getBoundingClientRect(); progress = Math.min(1, Math.max(0, (window.innerHeight * 0.6 - r.top) / r.height)); }; update(); window.addEventListener('scroll', update, { passive: true });">
                {{-- rail --}}
                <div class="absolute bottom-0 left-5 top-0 w-0.5 -translate-x-1/2 bg-gray-200 dark:bg-gray-800 md:left-1/2" aria-hidden="true">
                    <div class="w-full origin-top bg-emerald-500" :style="`height: ${progress * 100}%`"></div>
                </div>

                @foreach ([
                    ['Activás la opción', 'Al publicar tu caso, o desde tu publicación si ya la tenés, nos avisás que querés que te tengamos en cuenta para las caminatas.', 'step-1'],
                    ['Armamos un grupo en tu zona y te incluimos', 'Juntamos a las familias que están buscando cerca tuyo, para que la búsqueda de una sume a la de todas.', 'step-2'],
                    ['Los presentamos por WhatsApp', 'Creamos el grupo para que se conozcan y establecemos las reglas de la caminata: cuidados, horarios y cómo reportar lo que vean.', 'step-3'],
                    ['Se comparte la lista de mascotas buscadas', 'Fotos, señas y zona de cada mascota del grupo. Cada persona que camina sabe a quién está buscando.', 'step-4'],
                    ['Se coordina la primera salida', 'Día, hora, punto de encuentro y recorrido. Y a caminar.', 'step-5'],
                ] as $index => [$title, $body, $scene])
                    <li class="relative grid items-center gap-6 pb-16 pl-14 last:pb-0 md:grid-cols-2 md:gap-16 md:pl-0"
                        x-data="{ seen: false }"
                        x-init="new IntersectionObserver(([e]) => { if (e.isIntersecting) { seen = true; } }, { threshold: 0.3 }).observe($el)"
                        :class="{ 'is-on': seen }">
                        {{-- node --}}
                        <span class="absolute left-5 top-0 flex h-10 w-10 -translate-x-1/2 items-center justify-center rounded-full border-2 text-sm font-bold transition-colors duration-500 md:left-1/2 md:top-1/2 md:-translate-y-1/2"
                              :class="seen ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-gray-300 bg-white text-gray-400 dark:border-gray-700 dark:bg-gray-900'">
                            {{ $index + 1 }}
                        </span>

                        <div class="cw-reveal {{ $index % 2 ? 'md:order-2 md:pl-4' : 'md:pr-4 md:text-right' }}" :class="{ 'is-on': seen }">
                            <h3 class="text-2xl font-bold">{{ $title }}</h3>
                            <p class="mt-3 text-lg leading-relaxed text-gray-600 dark:text-gray-300">{{ $body }}</p>
                        </div>

                        <div class="cw-reveal {{ $index % 2 ? 'md:order-1' : '' }}" :class="{ 'is-on': seen }" style="transition-delay: .15s" aria-hidden="true">
                            <div class="cw-scene overflow-hidden rounded-3xl bg-stone-50 ring-1 ring-gray-200 dark:bg-gray-950/60 dark:ring-gray-800">
                                @include('search-walks._'.$scene)
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ═══════════ Guidelines ═══════════ --}}
    <section class="bg-gray-900 py-16 text-white dark:bg-black sm:py-24">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
            <div class="lg:col-span-2">
                <p class="text-sm font-semibold uppercase tracking-wider text-emerald-400">Pautas</p>
                <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Buscar bien es buscar cuidándonos</h2>
                <p class="mt-4 text-gray-300">Un adelanto de las reglas de la caminata. Cuando se arma tu grupo, el equipo te comparte el detalle.</p>
            </div>
            <ul class="grid gap-4 sm:grid-cols-2 lg:col-span-3">
                @foreach ([
                    'Siempre en grupo y de día.',
                    'El punto de encuentro, siempre en un lugar público.',
                    'Llevá las fotos de todas las mascotas del grupo.',
                    'No entres a propiedades privadas ni persigas a un animal asustado: observá y avisá.',
                    'Preguntá a vecinos, comercios, encargados de edificio y paseadores.',
                    'Anotá cada avistamiento con lugar y hora y reportalo en Misión Mascota.',
                    'Nadie está obligado a compartir sus datos de contacto.',
                ] as $guideline)
                    <li class="flex gap-3 rounded-2xl bg-white/5 p-4 ring-1 ring-white/10">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 fill-emerald-400" aria-hidden="true"><use href="#cw-paw"/></svg>
                        <span class="text-gray-100">{{ $guideline }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ═══════════ Join ═══════════ --}}
    <section id="sumarme" class="scroll-mt-20 py-16 sm:py-24">
        <div class="mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
            {{-- Back home: draws itself once on screen --}}
            <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50 dark:bg-emerald-950/50 dark:text-emerald-400 dark:ring-emerald-950/30" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="h-10 w-10" data-scene data-still="2">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                        <path stroke-dasharray="18" d="M4.5 21.5h15"><animate fill="freeze" attributeName="stroke-dashoffset" dur="0.3s" values="18;0"/></path>
                        <path stroke-dasharray="16" stroke-dashoffset="16" d="M4.5 21.5v-13.5M19.5 21.5v-13.5"><animate fill="freeze" attributeName="stroke-dashoffset" begin="0.3s" dur="0.3s" to="0"/></path>
                        <path stroke-dasharray="28" stroke-dashoffset="28" d="M2 10l10 -8l10 8"><animate fill="freeze" attributeName="stroke-dashoffset" begin="0.6s" dur="0.4s" to="0"/></path>
                        <path stroke-dasharray="26" stroke-dashoffset="26" d="M9.5 21.5v-9h5v9"><animate fill="freeze" attributeName="stroke-dashoffset" begin="0.9s" dur="0.6s" to="0"/></path>
                    </g>
                </svg>
            </div>
            <h2 class="text-3xl font-bold sm:text-4xl">¿Querés que te tengamos en cuenta para las caminatas de tu zona?</h2>

            @if (session('search_walks'))
                <p class="mx-auto mt-6 max-w-xl rounded-2xl bg-emerald-50 p-4 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200" role="status">{{ session('search_walks') }}</p>
            @endif

            @if ($posts->isNotEmpty())
                <p class="mt-4 text-lg text-gray-600 dark:text-gray-300">Activalo en tus publicaciones. El equipo te va a contactar para coordinar.</p>
                <ul class="mx-auto mt-8 max-w-xl divide-y divide-gray-200 rounded-3xl border border-gray-200 text-left dark:divide-gray-800 dark:border-gray-800">
                    @foreach ($posts as $row)
                        <li class="flex items-center justify-between gap-4 p-4">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold">{{ $row['pet']->name ?: 'Sin nombre' }}</span>
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ $row['kind'] }}</span>
                            </span>
                            <form method="POST" action="{{ route('pet.search-walks.update', $row['pet']) }}">
                                @csrf
                                <input type="hidden" name="opted_in" value="{{ $row['opted_in'] ? 0 : 1 }}">
                                @if ($row['opted_in'])
                                    <button type="submit" class="rounded-full border border-emerald-600 px-4 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-950/50">✓ Anotado · dejar</button>
                                @else
                                    <button type="submit" class="rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">Sumarme</button>
                                @endif
                            </form>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 text-lg text-gray-600 dark:text-gray-300">Si estás buscando a tu mascota, o tenés una en tránsito, activá <em>Caminatas solidarias</em> al publicar el caso.</p>
                <div class="mx-auto mt-8 grid max-w-xl gap-4 text-left sm:grid-cols-2">
                    <div class="rounded-3xl border border-gray-200 p-5 dark:border-gray-800">
                        <p class="font-semibold">Busco a mi mascota</p>
                        <div class="mt-3 flex gap-2">
                            <a href="{{ route('lost-dogs.create') }}" class="rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">Perro</a>
                            <a href="{{ route('lost-cats.create') }}" class="rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">Gato</a>
                        </div>
                    </div>
                    <div class="rounded-3xl border border-gray-200 p-5 dark:border-gray-800">
                        <p class="font-semibold">Tengo una en tránsito</p>
                        <div class="mt-3 flex gap-2">
                            <a href="{{ route('found-dogs.create') }}" class="rounded-full border border-gray-300 px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">Perro</a>
                            <a href="{{ route('found-cats.create') }}" class="rounded-full border border-gray-300 px-4 py-2 text-sm font-semibold transition hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">Gato</a>
                        </div>
                    </div>
                </div>
            @endif

            <div id="sumarte" class="mx-auto mt-10 max-w-xl scroll-mt-24 border-t border-gray-200 pt-8 dark:border-gray-800">
                <p class="text-gray-600 dark:text-gray-300">¿No buscás a ninguna mascota pero querés sumar tus ojos y tus pasos?</p>

                @auth
                    @if (auth()->user()->hasVerifiedEmail())
                        <form method="POST" action="{{ route('search-walks.volunteer.store') }}" class="mt-6 grid gap-4 text-left sm:grid-cols-2">
                            @csrf
                            <label class="block">
                                <span class="text-sm font-semibold">Barrio o esquina cercana</span>
                                <input type="text" name="zone" required maxlength="120" value="{{ old('zone', $volunteer?->location?->zone) }}" placeholder="Ej.: Villa Crespo" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                                @error('zone')<span class="mt-1 block text-sm text-red-600 dark:text-red-400">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="text-sm font-semibold">Localidad</span>
                                <input type="text" name="city" required maxlength="120" value="{{ old('city', $volunteer?->location?->city) }}" placeholder="Ej.: CABA" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                                @error('city')<span class="mt-1 block text-sm text-red-600 dark:text-red-400">{{ $message }}</span>@enderror
                            </label>
                            <label class="block sm:col-span-2">
                                <span class="text-sm font-semibold">WhatsApp <span class="font-normal text-gray-500 dark:text-gray-400">(opcional)</span></span>
                                <input type="tel" name="phone" maxlength="30" value="{{ old('phone', $volunteer?->phone) }}" placeholder="11 1234 5678" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                                @error('phone')<span class="mt-1 block text-sm text-red-600 dark:text-red-400">{{ $message }}</span>@enderror
                            </label>
                            <p class="text-sm text-gray-500 dark:text-gray-400 sm:col-span-2">No hace falta tu dirección: con el barrio alcanza para armar el grupo de tu zona.</p>
                            <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                                <button type="submit" class="rounded-full bg-emerald-600 px-6 py-3 font-semibold text-white transition hover:bg-emerald-700">{{ $volunteer ? 'Guardar cambios' : 'Quiero ayudar a buscar' }}</button>
                            </div>
                        </form>
                        @if ($volunteer)
                            <form method="POST" action="{{ route('search-walks.volunteer.destroy') }}" class="mt-3 text-left">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-gray-500 underline hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">✓ Estás anotado · dejar de participar</button>
                            </form>
                        @endif
                    @else
                        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Verificá tu email para sumarte a las caminatas.</p>
                    @endif
                @else
                    <a href="{{ route('search-walks.volunteer.join') }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-emerald-600 px-6 py-3 font-semibold text-white transition hover:bg-emerald-700">Ingresá para sumarte</a>
                @endauth

                @if ($volunteerWhatsAppLink)
                    <a href="{{ $volunteerWhatsAppLink }}" target="_blank" rel="noopener" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-gray-600 underline hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100">
                        <svg class="h-4 w-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true"><use href="#cw-whatsapp"/></svg>
                        ¿Dudas? Escribinos
                    </a>
                @endif
            </div>

            <p class="mt-10 text-sm text-gray-500 dark:text-gray-400">
                Las caminatas forman parte de las <a href="{{ route('local-network.index') }}" class="underline hover:text-gray-700 dark:hover:text-gray-200">Redes Locales</a> de Misión Mascota.
                Anotarte solo nos permite contactarte: tus datos no se comparten con otras familias sin tu confirmación.
            </p>
        </div>
    </section>
</div>

@endsection

@push('scripts')
<script @cspNonce>
    (() => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        /* SMIL scenes: play while on screen; under reduced motion, freeze on a telling frame. */
        document.querySelectorAll('.mm-walks svg[data-scene]').forEach((svg) => {
            if (typeof svg.pauseAnimations !== 'function') {
                return;
            }

            if (reduce) {
                svg.setCurrentTime(parseFloat(svg.dataset.still || '0'));
                svg.pauseAnimations();

                return;
            }

            svg.pauseAnimations();
            new IntersectionObserver(([entry]) => {
                entry.isIntersecting ? svg.unpauseAnimations() : svg.pauseAnimations();
            }, { threshold: 0.2 }).observe(svg);
        });
    })();

    function searchWalksMap() {
        return {
            chapter: 0,
            init() {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }

                this.$watch('chapter', (now, before) => {
                    if (now > before) {
                        document.getElementById(`cw-motion-${now}`)?.beginElement();
                    }
                });
            },
        };
    }
</script>
@endpush
