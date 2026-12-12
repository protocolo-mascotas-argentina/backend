@extends('layouts.landing')

@section('title', 'Reencuentros de la comunidad')

@push('head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;1,9..144,500&display=swap" rel="stylesheet">
<style @cspNonce>
    .mm-reunions {
        --rw-paper: #fff8ef;
        --rw-paper-2: #ffefe0;
        --rw-card: #ffffff;
        --rw-ink: #2a1a10;
        --rw-ink-soft: #4d3a2c;
        --rw-muted: #8a7363;
        --rw-line: #efdcc8;
        --rw-sun: #f97316;
        --rw-coral: #f43f5e;
        --rw-gold: #f59e0b;
        --rw-shadow: 0 1px 2px rgba(80, 40, 10, .06), 0 12px 32px -12px rgba(120, 60, 20, .22);
        background:
            radial-gradient(1200px 500px at 85% -10%, rgba(251, 146, 60, .18), transparent 60%),
            radial-gradient(900px 400px at -10% 10%, rgba(244, 63, 94, .10), transparent 60%),
            var(--rw-paper);
        color: var(--rw-ink);
    }
    .dark .mm-reunions {
        --rw-paper: #15100c;
        --rw-paper-2: #1e1610;
        --rw-card: #221912;
        --rw-ink: #f7ece2;
        --rw-ink-soft: #e2d2c4;
        --rw-muted: #b49e8c;
        --rw-line: #3b2c21;
        --rw-shadow: 0 1px 2px rgba(0, 0, 0, .4), 0 16px 36px -14px rgba(0, 0, 0, .7);
        background:
            radial-gradient(1200px 500px at 85% -10%, rgba(249, 115, 22, .16), transparent 60%),
            radial-gradient(900px 400px at -10% 10%, rgba(244, 63, 94, .10), transparent 60%),
            var(--rw-paper);
    }
    .mm-reunions .rw-display { font-family: 'Fraunces', Georgia, serif; font-optical-sizing: auto; letter-spacing: -.01em; }
    .mm-reunions .rw-hand, .mm-reunions .rw-hand-plain { font-family: 'Caveat', cursive; font-weight: 600; }
    .mm-reunions .rw-hand { background: var(--rw-sun); color: #fff; }
    .mm-reunions .rw-muted { color: var(--rw-muted); }
    .mm-reunions .rw-ink-soft { color: var(--rw-ink-soft); }
    .mm-reunions .rw-line { border-color: var(--rw-line); }
    .mm-reunions .rw-link { color: var(--rw-sun); }
    .mm-reunions .rw-link:hover { text-decoration: underline; text-underline-offset: 3px; }
    .mm-reunions .rw-eyebrow { font-size: .7rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--rw-sun); }
    .mm-reunions .rw-grain::after {
        content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .35; mix-blend-mode: multiply;
        background-image: radial-gradient(rgba(120, 60, 20, .12) 1px, transparent 1px); background-size: 4px 4px;
    }
    .dark .mm-reunions .rw-grain::after { mix-blend-mode: screen; background-image: radial-gradient(rgba(255, 220, 190, .05) 1px, transparent 1px); }

    /* Hero collage */
    .mm-reunions .rw-polaroid {
        position: absolute; width: 46%; padding: 8px 8px 26px; background: var(--rw-card); border-radius: 4px;
        box-shadow: var(--rw-shadow); animation: rw-float 7s ease-in-out infinite;
    }
    .mm-reunions .rw-polaroid img { aspect-ratio: 1; width: 100%; object-fit: cover; border-radius: 2px; }
    .mm-reunions .rw-polaroid:nth-child(1) { left: 2%; top: 12%; rotate: -8deg; animation-delay: -1s; }
    .mm-reunions .rw-polaroid:nth-child(2) { left: 30%; top: 0; rotate: 3deg; z-index: 2; animation-delay: -3s; }
    .mm-reunions .rw-polaroid:nth-child(3) { right: 0; top: 18%; rotate: 9deg; animation-delay: -5s; }
    .mm-reunions .rw-polaroid:nth-child(4) { left: 12%; top: 48%; rotate: 5deg; z-index: 3; animation-delay: -2s; }
    .mm-reunions .rw-polaroid:nth-child(5) { right: 8%; top: 52%; rotate: -5deg; z-index: 1; animation-delay: -4s; }
    @keyframes rw-float { 0%, 100% { translate: 0 0; } 50% { translate: 0 -6px; } }

    /* Stats */
    .mm-reunions .rw-panel { background: var(--rw-card); border: 1px solid var(--rw-line); border-radius: 18px; box-shadow: var(--rw-shadow); }
    .mm-reunions .rw-stat + .rw-stat { border-left: 1px dashed var(--rw-line); }
    @media (max-width: 1023px) { .mm-reunions .rw-stat:nth-child(odd) { border-left: 0; } .mm-reunions .rw-stat:nth-child(n+3) { border-top: 1px dashed var(--rw-line); } }
    .mm-reunions .rw-number { font-family: 'Fraunces', Georgia, serif; font-weight: 600; line-height: 1; letter-spacing: -.02em; }
    .mm-reunions .rw-bar { height: 8px; border-radius: 99px; background: var(--rw-paper-2); overflow: hidden; }
    .mm-reunions .rw-bar > span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--rw-sun), var(--rw-coral)); transform-origin: left; animation: rw-grow 1.1s cubic-bezier(.2, .8, .2, 1) both; }
    @keyframes rw-grow { from { transform: scaleX(0); } }

    /* Filters */
    .mm-reunions .rw-chip { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .9rem; border-radius: 99px; border: 1px solid var(--rw-line); background: var(--rw-card); font-size: .875rem; cursor: pointer; transition: all .2s; }
    .mm-reunions .rw-chip:hover { border-color: var(--rw-sun); }
    .mm-reunions .rw-chip:has(input:checked) { background: var(--rw-ink); color: var(--rw-paper); border-color: var(--rw-ink); }
    .mm-reunions .rw-chip input { position: absolute; opacity: 0; pointer-events: none; }
    .mm-reunions .rw-select { border-radius: 99px; border: 1px solid var(--rw-line); background: var(--rw-card); color: var(--rw-ink); padding: .45rem 2.2rem .45rem .9rem; font-size: .875rem; }

    /* Cards */
    .mm-reunions .rw-card {
        background: var(--rw-card); border-radius: 10px; padding: 10px 10px 0; box-shadow: var(--rw-shadow);
        transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .35s;
        animation: rw-rise .7s cubic-bezier(.2, .8, .2, 1) both; animation-delay: calc(var(--i) * 60ms);
    }
    .mm-reunions .rw-card:hover { transform: translateY(-4px) rotate(-.4deg); }
    .mm-reunions .rw-card:nth-child(even):hover { transform: translateY(-4px) rotate(.4deg); }
    @keyframes rw-rise { from { opacity: 0; transform: translateY(18px); } }
    .mm-reunions .rw-tape { position: absolute; top: -10px; left: 50%; width: 84px; height: 22px; translate: -50% 0; rotate: -3deg; background: rgba(251, 191, 36, .55); backdrop-filter: blur(1px); border-radius: 2px; }
    .mm-reunions .rw-stamp {
        font: 700 .7rem/1 ui-monospace, SFMono-Regular, Menlo, monospace; letter-spacing: .08em; padding: .35rem .5rem;
        color: #fff; background: rgba(42, 26, 16, .72); border: 1px dashed rgba(255, 255, 255, .55); border-radius: 4px; rotate: 4deg; backdrop-filter: blur(2px);
    }
    .mm-reunions .rw-card.is-ours { box-shadow: 0 0 0 1px rgba(168, 85, 247, .28), var(--rw-shadow); }
    .mm-reunions .rw-ours { display: inline-flex; align-items: center; gap: .35rem; padding: .2rem .65rem; border-radius: 99px; font-size: .75rem; font-weight: 600; color: #7e22ce; background: rgba(168, 85, 247, .1); }
    .dark .mm-reunions .rw-ours { color: #d8b4fe; background: rgba(168, 85, 247, .16); }
    .mm-reunions .rw-quote { border-left: 3px solid var(--rw-coral); padding-left: .75rem; font-style: italic; color: var(--rw-ink-soft); }

    /* Journey */
    .mm-reunions .rw-journey { position: relative; display: grid; gap: .55rem; padding-left: 1.15rem; font-size: .875rem; }
    .mm-reunions .rw-journey::before { content: ''; position: absolute; left: .3rem; top: .45rem; bottom: .45rem; width: 2px; background: linear-gradient(var(--rw-line), var(--rw-sun)); border-radius: 2px; }
    .mm-reunions .rw-step { position: relative; display: flex; justify-content: space-between; gap: .75rem; align-items: baseline; }
    .mm-reunions .rw-step::before { content: ''; position: absolute; left: -1.03rem; top: .38rem; width: .55rem; height: .55rem; border-radius: 99px; background: var(--rw-card); border: 2px solid var(--rw-muted); }
    .mm-reunions .rw-step dt { color: var(--rw-muted); }
    .mm-reunions .rw-step dd { font-weight: 600; text-align: right; }
    .mm-reunions .rw-step.is-home::before { background: var(--rw-sun); border-color: var(--rw-sun); box-shadow: 0 0 0 4px rgba(249, 115, 22, .2); }
    .mm-reunions .rw-step.is-home dt { color: var(--rw-sun); font-weight: 700; }

    /* Reactions */
    .mm-reunions .rw-react { display: inline-flex; align-items: center; gap: .35rem; padding: .3rem .7rem; border-radius: 99px; border: 1px solid var(--rw-line); background: transparent; font-size: .85rem; transition: all .2s; }
    .mm-reunions .rw-react:hover { border-color: var(--rw-sun); background: var(--rw-paper-2); }
    .mm-reunions .rw-react.is-on { background: linear-gradient(135deg, #fff1e6, #ffe4e6); border-color: var(--rw-coral); }
    .dark .mm-reunions .rw-react.is-on { background: linear-gradient(135deg, rgba(249, 115, 22, .2), rgba(244, 63, 94, .2)); }
    .mm-reunions .rw-react.is-on .rw-react-emoji { animation: rw-pop .45s cubic-bezier(.3, 1.6, .5, 1); }
    @keyframes rw-pop { 40% { transform: scale(1.5) rotate(-10deg); } }
    .mm-reunions .rw-confetti { position: absolute; left: 50%; top: 50%; width: 7px; height: 7px; border-radius: 2px; pointer-events: none; animation: rw-burst .8s ease-out forwards; }
    @keyframes rw-burst { to { transform: translate(var(--x), var(--y)) rotate(var(--r)); opacity: 0; } }

    /* Story reader */
    .mm-reunions .rw-dialog { padding: 0; border: 0; background: transparent; max-width: min(640px, calc(100vw - 2rem)); width: 100%; }
    .mm-reunions .rw-dialog::backdrop { background: rgba(20, 10, 4, .7); backdrop-filter: blur(4px); }
    .mm-reunions .rw-dialog[open] .rw-dialog-panel { animation: rw-rise .35s cubic-bezier(.2, .8, .2, 1); }
    .mm-reunions .rw-dialog-panel { background: var(--rw-card); color: var(--rw-ink); border-radius: 18px; overflow: hidden; max-height: calc(100vh - 3rem); overflow-y: auto; }
    .mm-reunions .rw-story { font-family: 'Fraunces', Georgia, serif; font-size: 1.08rem; line-height: 1.75; color: var(--rw-ink-soft); }
    .mm-reunions .rw-story::first-letter { float: left; font-size: 3.2rem; line-height: .9; padding: .3rem .5rem 0 0; color: var(--rw-sun); font-weight: 600; }

    @media (prefers-reduced-motion: reduce) {
        .mm-reunions *, .mm-reunions *::before, .mm-reunions *::after { animation: none !important; transition: none !important; }
    }
</style>
@endpush

@section('content')

@include('landing.header')

<div class="mm-reunions min-h-screen">
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-10 sm:pt-14">

        {{-- Hero --}}
        <section class="grid items-center gap-10 lg:grid-cols-[1.15fr_1fr]">
            <div>
                <p class="rw-eyebrow">Reencuentros de la comunidad</p>
                <h1 class="rw-display mt-3 text-5xl font-semibold leading-[1.02] sm:text-6xl">
                    Volvieron <em class="font-medium" style="color: var(--rw-sun)">a casa.</em>
                </h1>
                <p class="rw-ink-soft mt-5 max-w-xl text-lg leading-relaxed">
                    Cada tarjeta es una mascota que volvió con su familia. Que sirvan de aliento para quienes todavía están
                    buscando: los reencuentros pasan, a veces el mismo día y a veces después de mucho tiempo.
                </p>

                <div class="mt-7 flex items-end gap-4">
                    <p class="rw-number text-6xl sm:text-7xl" style="color: var(--rw-sun)"
                       x-data="countUp({{ $stats['total'] }})"
                       x-text="shown.toLocaleString('es-AR')">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                    <p class="rw-muted pb-2 text-sm leading-snug">reencuentros<br>que nos contaron</p>
                </div>
            </div>

            <div class="relative mx-auto hidden aspect-[5/4] w-full max-w-md sm:block" aria-hidden="true">
                @forelse ($heroPhotos as $photo)
                    <div class="rw-polaroid"><img src="{{ $photo }}" alt="" loading="lazy"></div>
                @empty
                    <div class="rw-polaroid"><div class="flex aspect-square items-center justify-center bg-orange-100 text-6xl dark:bg-orange-950/40">🐶</div></div>
                    <div class="rw-polaroid"><div class="flex aspect-square items-center justify-center bg-rose-100 text-6xl dark:bg-rose-950/40">🐱</div></div>
                    <div class="rw-polaroid"><div class="flex aspect-square items-center justify-center bg-amber-100 text-6xl dark:bg-amber-950/40">🏠</div></div>
                @endforelse
            </div>
        </section>

        {{-- Disclaimer --}}
        <aside class="rw-panel rw-grain relative mt-10 flex gap-4 overflow-hidden p-5 sm:p-6" role="note">
            <span class="text-2xl" aria-hidden="true">💜</span>
            <p class="rw-ink-soft text-sm leading-relaxed">
                Estos reencuentros son los que las familias nos cuentan. Muchos ocurren gracias a vecinos, carteles,
                veterinarias o redes, y no necesariamente por Misión Mascota. Los celebramos todos igual, y contarnos
                cada uno es importante para darle el cierre adecuado al caso 💜
            </p>
        </aside>

        @if (session('reunions_wall'))
            <div class="dui-alert dui-alert-success mt-4" role="status">
                <span>{{ session('reunions_wall') }}</span>
            </div>
        @endif

        {{-- Números de la comunidad --}}
        @if ($medianText || $stats['withinWeekPct'] !== null || $stats['longSearches'] > 0 || $earlyReportText || $stats['sources'] || $stats['provinces'])
            <section class="mt-10" aria-labelledby="reunions-stats-title">
                <h2 id="reunions-stats-title" class="rw-display text-2xl font-semibold">La comunidad en números</h2>

                <div class="rw-panel mt-4 grid grid-cols-2 lg:grid-cols-4">
                    <div class="rw-stat p-5 sm:p-6">
                        <p class="rw-number text-4xl">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                        <p class="rw-muted mt-2 text-xs">reencuentros que nos contaron</p>
                    </div>
                    @if ($medianText)
                        <div class="rw-stat p-5 sm:p-6">
                            <p class="rw-number text-4xl" style="color: var(--rw-sun)">{{ $medianText }}</p>
                            <p class="rw-muted mt-2 text-xs">es lo que suele tardar en volver (mediana)</p>
                        </div>
                    @endif
                    @if ($stats['withinWeekPct'] !== null)
                        <div class="rw-stat p-5 sm:p-6">
                            <p class="rw-number text-4xl" style="color: var(--rw-coral)">{{ $stats['withinWeekPct'] }}%</p>
                            <p class="rw-muted mt-2 text-xs">volvió dentro de la primera semana</p>
                        </div>
                    @endif
                    @if ($stats['longSearches'] > 0)
                        <div class="rw-stat p-5 sm:p-6">
                            <p class="rw-number text-4xl" style="color: var(--rw-gold)">{{ number_format($stats['longSearches'], 0, ',', '.') }}</p>
                            <p class="rw-muted mt-2 text-xs">volvieron después de más de un mes</p>
                        </div>
                    @endif
                </div>

                @if ($earlyReportText || $stats['sources'] || $stats['provinces'])
                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        @if ($earlyReportText)
                            <div class="rw-panel p-6 md:col-span-2">
                                <p class="rw-eyebrow">Publicar pronto suma</p>
                                <p class="rw-ink-soft mt-2 text-sm leading-relaxed">
                                    Entre los reencuentros que nos contaron, las mascotas publicadas dentro de las primeras 24 horas
                                    volvieron en <strong>{{ $earlyReportText['early'] }}</strong> (mediana); las publicadas más tarde,
                                    en <strong>{{ $earlyReportText['late'] }}</strong>.
                                </p>
                                <div class="mt-4 grid gap-2 text-xs">
                                    <div class="grid grid-cols-[7rem_1fr] items-center gap-3">
                                        <span class="rw-muted">Dentro de 24 h</span>
                                        <div class="rw-bar"><span style="width: {{ $earlyReportText['earlyWidth'] }}%"></span></div>
                                    </div>
                                    <div class="grid grid-cols-[7rem_1fr] items-center gap-3">
                                        <span class="rw-muted">Más tarde</span>
                                        <div class="rw-bar"><span style="width: 100%; animation-delay: .15s"></span></div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($stats['sources'])
                            <div class="rw-panel p-6">
                                <p class="rw-eyebrow">¿Cómo se reencontraron?</p>
                                <p class="rw-muted text-xs">Según lo que cuentan las familias</p>
                                <ul class="mt-4 flex flex-col gap-3">
                                    @foreach ($stats['sources'] as $label => $percent)
                                        <li class="text-sm">
                                            <div class="mb-1 flex justify-between gap-2">
                                                <span>{{ $label }}</span>
                                                <span class="rw-muted tabular-nums">{{ $percent }}%</span>
                                            </div>
                                            <div class="rw-bar"><span style="width: {{ $percent }}%; animation-delay: {{ $loop->index * 80 }}ms"></span></div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($stats['provinces'])
                            <div class="rw-panel p-6">
                                <p class="rw-eyebrow">Dónde más reencuentros nos contaron</p>
                                <ol class="mt-4 flex flex-col gap-2.5">
                                    @foreach ($stats['provinces'] as $province => $count)
                                        <li class="flex items-baseline gap-3 text-sm">
                                            <span class="rw-number w-6 text-lg" style="color: var(--rw-sun)">{{ $loop->iteration }}</span>
                                            <span class="flex-1">{{ $province }}</span>
                                            <span class="rw-muted tabular-nums">{{ $count }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    </div>
                @endif

                <p class="rw-muted mt-2 text-right text-xs">Datos informados por las familias.</p>
            </section>
        @else
            <p class="rw-muted mt-4 text-right text-xs">Datos informados por las familias.</p>
        @endif

        {{-- Invitación a contar el reencuentro --}}
        @if ($openPosts !== [])
            <section class="relative mt-10 overflow-hidden rounded-[18px] p-6 text-white shadow-lg sm:p-8" style="background: linear-gradient(120deg, var(--rw-sun), var(--rw-coral))">
                <span class="pointer-events-none absolute -right-6 -top-8 text-[9rem] leading-none opacity-15" aria-hidden="true">🏠</span>
                <p class="rw-display relative text-2xl font-semibold">¿Te reencontraste con tu mascota? Contanos y cerremos el caso juntos.</p>
                <div class="relative mt-4 flex flex-wrap gap-2">
                    @foreach ($openPosts as $post)
                        <a href="{{ $post['url'] }}" class="dui-btn dui-btn-sm border-none bg-white text-orange-700 hover:bg-orange-50">Avisar el reencuentro de {{ $post['name'] }}</a>
                    @endforeach
                </div>
            </section>
        @else
            <p class="rw-muted mt-10 text-center text-sm">
                ¿Te reencontraste con tu mascota? Contanos y cerremos el caso juntos.
            </p>
        @endif

        {{-- Filtros --}}
        <div class="mt-12 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="rw-display text-3xl font-semibold">Sus historias</h2>
                <p class="rw-muted mt-1 text-sm">{{ number_format($cards->total(), 0, ',', '.') }} {{ $cards->total() === 1 ? 'reencuentro' : 'reencuentros' }} para recorrer</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reunions.index') }}" class="mt-4 flex flex-wrap items-center gap-2" x-data @change="$el.requestSubmit()">
            <label class="rw-chip">
                <input type="radio" name="especie" value="" @checked(! $filters['species'])>
                Todas
            </label>
            @foreach ($speciesOptions as $species)
                <label class="rw-chip">
                    <input type="radio" name="especie" value="{{ $species->value }}" @checked($filters['species'] === $species->value)>
                    <span aria-hidden="true">{{ $species->value === 'C' ? '🐱' : '🐶' }}</span> {{ $species->label() }}
                </label>
            @endforeach

            <label class="rw-chip">
                <input type="checkbox" name="historias" value="1" @checked($filters['stories'])>
                📖 Con historia
            </label>

            <label class="rw-chip">
                <input type="checkbox" name="largas" value="1" @checked($filters['long'])>
                ⏳ Búsquedas largas (más de un mes)
            </label>

            <label class="sr-only" for="rw-province">Provincia</label>
            <select id="rw-province" name="provincia" class="rw-select">
                <option value="">Todas las provincias</option>
                @foreach ($provinces as $province)
                    <option value="{{ $province }}" @selected($filters['province'] === $province)>{{ $province }}</option>
                @endforeach
            </select>

            <noscript><button type="submit" class="dui-btn dui-btn-sm">Filtrar</button></noscript>

            @if ($filters['species'] || $filters['province'] || $filters['long'] || $filters['stories'])
                <a href="{{ route('reunions.index') }}" class="rw-link ml-1 text-sm font-medium">Limpiar</a>
            @endif
        </form>

        {{-- Tarjetas --}}
        @if ($cards->isEmpty())
            <div class="rw-panel mt-8 p-12 text-center">
                <p class="text-4xl" aria-hidden="true">🐾</p>
                <p class="rw-ink-soft mt-3">Todavía no hay reencuentros con estos filtros. Cada historia que nos cuentan suma esperanza.</p>
            </div>
        @else
            @if ($cards->onFirstPage() && $cards->first()->viaMisionMascota)
                <p class="rw-ink-soft mt-8 max-w-2xl text-sm leading-relaxed">
                    <span aria-hidden="true">💜</span>
                    Primero, los reencuentros que, según las familias, empezaron con una coincidencia en Misión Mascota.
                    Nos emociona haber sido parte; el mérito es de quienes nunca dejaron de buscar y de quienes cuidaron mientras tanto.
                </p>
            @endif
            <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cards as $card)
                    <x-reunions.card :card="$card" :kinds="$reactionKinds" :index="$loop->index">
                        @can('system')
                            <form method="POST" action="{{ route('reunions.visibility', ['type' => $card->type, 'id' => $card->id]) }}" class="ml-auto">
                                @csrf
                                <input type="hidden" name="hidden" value="1">
                                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error" title="Ocultar del muro (equipo)">Ocultar</button>
                            </form>
                        @endcan
                    </x-reunions.card>
                @endforeach
            </div>

            @if ($cards->hasPages())
                <div class="mt-12">
                    {{ $cards->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script @cspNonce>
    document.addEventListener('alpine:init', () => {
        Alpine.data('countUp', (target) => ({
            shown: target,
            init() {
                if (target < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }
                this.shown = 0;
                const start = performance.now();
                const tick = (now) => {
                    const progress = Math.min((now - start) / 1400, 1);
                    this.shown = Math.round(target * (1 - Math.pow(1 - progress, 3)));
                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    }
                };
                requestAnimationFrame(tick);
            },
        }));

        Alpine.data('reunionCard', ({ url, counts, mine }) => ({
            counts,
            mine,
            busy: false,
            async toggle(kind, event) {
                if (this.busy) {
                    return;
                }
                this.busy = true;
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({ kind }),
                    });
                    if (!response.ok) {
                        return;
                    }
                    const data = await response.json();
                    this.counts = data.counts;
                    this.mine = data.reacted
                        ? [...this.mine, kind]
                        : this.mine.filter((existing) => existing !== kind);
                    if (data.reacted) {
                        this.burst(event?.currentTarget);
                    }
                } finally {
                    this.busy = false;
                }
            },
            burst(button) {
                if (!button || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }
                const colors = ['#f97316', '#f43f5e', '#f59e0b', '#fb7185', '#fdba74'];
                for (let i = 0; i < 12; i++) {
                    const piece = document.createElement('span');
                    const angle = (Math.PI * 2 * i) / 12;
                    const distance = 26 + Math.random() * 18;
                    piece.className = 'rw-confetti';
                    piece.style.background = colors[i % colors.length];
                    piece.style.setProperty('--x', `${Math.cos(angle) * distance}px`);
                    piece.style.setProperty('--y', `${Math.sin(angle) * distance}px`);
                    piece.style.setProperty('--r', `${Math.random() * 360}deg`);
                    button.appendChild(piece);
                    setTimeout(() => piece.remove(), 850);
                }
            },
        }));
    });
</script>
@endpush
