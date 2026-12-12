@extends('layouts.dashboard')

@section('title', 'Repaso caso por caso · '.($pet->name ?: 'tu mascota').' · '.$pet->reference())

@section('containerWidth', 'max-w-none')

@section('mainPadding', 'p-2 sm:p-3')

@section('bodyBackground', 'bg-base-100')

@section('content')
<div class="flex h-[calc(100dvh-5rem)] min-h-[32rem] flex-col gap-2 sm:h-[calc(100dvh-5.5rem)] sm:gap-3 lg:min-h-[38rem]"
     @if($summary['total'] > 0) x-data="caseReview(@js($movie))" @keydown.window="onKey($event)" @endif>

    {{-- HUD --}}
    <header class="flex flex-none items-center gap-2 px-1 py-1 sm:gap-3">
        <a href="{{ route('pet.profile', $pet) }}" class="dui-btn dui-btn-ghost dui-btn-sm dui-btn-square" aria-label="Volver a la ficha">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
        </a>

        @if($movie['lost']['photos'][0]['thumb'] ?? null)
            <img src="{{ $movie['lost']['photos'][0]['thumb'] }}" alt="" class="h-10 w-10 flex-none rounded-xl object-cover ring-2 ring-primary/30">
        @endif

        <div class="min-w-0 flex-1 lg:flex-none">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-base-content/50">Repaso caso por caso</p>
            <p class="flex items-center gap-1.5 truncate">
                <span class="truncate font-bold">{{ $pet->name ?: 'Sin nombre' }}</span>
                <span class="flex-none rounded-md bg-primary/10 px-1.5 font-mono text-xs font-bold text-primary">{{ $pet->reference() }}</span>
            </p>
        </div>

        @if($summary['total'] > 0)
            <div class="flex flex-none items-center gap-3 lg:ms-2 lg:border-l lg:border-base-content/10 lg:ps-4">
                <div class="dui-radial-progress flex-none bg-base-200 text-primary"
                     style="--value: {{ $summary['coverage'] }}; --size: 2.75rem; --thickness: 4px;"
                     :style="`--value: ${coverage}; --size: 2.75rem; --thickness: 4px;`"
                     role="progressbar" aria-label="Porcentaje repasado" :aria-valuenow="coverage">
                    <span class="text-[11px] font-bold text-base-content" x-text="coverage + '%'">{{ $summary['coverage'] }}%</span>
                </div>
                <span x-show="hud.pending_decisions > 0" class="dui-badge dui-badge-warning dui-badge-sm gap-1 font-semibold tabular-nums lg:hidden" title="Esperan tu decisión">
                    <span x-text="hud.pending_decisions">{{ $summary['pending_decisions'] }}</span> ⚑
                </span>
                <dl class="hidden items-center gap-5 lg:flex">
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-base-content/50">Analizados</dt>
                        <dd class="text-lg font-bold leading-none tabular-nums">{{ $summary['total'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-base-content/50">Repasados</dt>
                        <dd class="text-lg font-bold leading-none tabular-nums" x-text="hud.reviewed">{{ $summary['reviewed'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-base-content/50">Esperan decisión</dt>
                        <dd class="text-lg font-bold leading-none tabular-nums" :class="hud.pending_decisions > 0 ? 'text-warning' : 'text-success'" x-text="hud.pending_decisions">{{ $summary['pending_decisions'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase tracking-wider text-base-content/50">Reservados</dt>
                        <dd class="text-lg font-bold leading-none tabular-nums" x-text="hud.spared">{{ $summary['spared'] }}</dd>
                    </div>
                    @if($summary['new_since'] > 0)
                        <div>
                            <dt class="text-[10px] uppercase tracking-wider text-base-content/50">Nuevos</dt>
                            <dd class="text-lg font-bold leading-none tabular-nums text-info">{{ $summary['new_since'] }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        @endif

        @if($people->isNotEmpty())
            <div class="relative flex-none" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" class="dui-btn dui-btn-ghost dui-btn-sm gap-1.5 px-2" :aria-expanded="open" title="Quién lo repasó">
                    <span class="flex -space-x-2">
                        @foreach($people->take(3) as $person)
                            <x-user-avatar :user="$person['user']" :size="22" iconOnly />
                        @endforeach
                    </span>
                    <span class="text-xs tabular-nums">{{ $people->count() }}</span>
                </button>
                <div x-show="open" x-cloak x-transition.origin.top
                     class="absolute end-0 top-full z-30 mt-2 w-80 max-w-[90vw] rounded-2xl bg-base-100 p-3 shadow-xl ring-1 ring-base-content/10">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-base-content/50">Quién lo repasó</p>
                    <ul class="flex max-h-80 flex-col gap-3 overflow-y-auto">
                        @foreach($people as $person)
                            <li class="flex items-start gap-2.5">
                                <x-user-avatar :user="$person['user']" :size="32" iconOnly />
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-1.5 text-sm">
                                        <span class="truncate font-semibold">{{ $isStaff ? $person['user']->name : $person['user']->username }}</span>
                                        @if($person['owner'])
                                            <span class="dui-badge dui-badge-primary dui-badge-xs">familia</span>
                                        @elseif($person['staff'])
                                            <span class="dui-badge dui-badge-ghost dui-badge-xs">equipo</span>
                                        @endif
                                    </p>
                                    <progress class="dui-progress {{ $person['coverage'] >= 100 ? 'dui-progress-success' : 'dui-progress-primary' }} mt-1 h-1 w-full" max="100" value="{{ $person['coverage'] }}"></progress>
                                    <p class="mt-0.5 text-[11px] text-base-content/60">
                                        {{ $person['reviewed'] }}/{{ $person['total'] }} ({{ $person['coverage'] }}%)
                                        @if($person['pending'] > 0) · {{ $person['pending'] }} sin decidir @endif
                                        @if($person['spared'] > 0) · {{ $person['spared'] }} reservados @endif
                                        @if($isStaff && $person['minutes'] > 0) · {{ $person['minutes'] }} min @endif
                                    </p>
                                    @if($person['completed_at'])
                                        <p class="text-[11px] {{ $person['current'] ? 'text-success' : 'text-base-content/50' }}">
                                            ✓ Repasó todo el {{ $person['completed_at']->translatedFormat('j \d\e F') }}{{ $person['current'] ? '' : ' (antes de la última actualización)' }}
                                        </p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="ms-auto flex flex-none items-center gap-2">
            @if($ownerProgress)
                <span class="hidden rounded-lg bg-base-200 px-2 py-1 text-xs text-base-content/70 xl:inline">La familia repasó {{ $ownerProgress['reviewed'] }} de {{ $ownerProgress['total'] }} ({{ $ownerProgress['coverage'] }}%)</span>
            @endif
            @if($latestRun?->isBuilding())
                <span class="flex items-center gap-2 text-xs text-base-content/70" x-data x-init="setTimeout(() => window.location.reload(), 15000)">
                    <span class="dui-loading dui-loading-spinner dui-loading-xs"></span> <span class="hidden sm:inline">Armando el repaso…</span>
                </span>
            @else
                @if($latestRun?->built_at)
                    <span class="hidden text-xs text-base-content/50 md:inline">Actualizado {{ $latestRun->built_at->translatedFormat('j M, H:i') }}</span>
                @endif
                @if($nextRequestAt === null)
                    <form method="POST" action="{{ route('pet.case-review.store', $pet) }}">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-sm {{ $summary['total'] > 0 ? 'dui-btn-ghost' : 'dui-btn-primary' }}" title="{{ $summary['total'] > 0 ? 'Actualizar revisión' : 'Armar el repaso' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                            <span class="hidden md:inline">{{ $summary['total'] > 0 ? 'Actualizar revisión' : 'Armar el repaso' }}</span>
                        </button>
                    </form>
                @else
                    <span class="hidden text-xs text-base-content/50 md:inline">Próxima actualización {{ $nextRequestAt->diffForHumans() }}</span>
                @endif
            @endif
        </div>
    </header>

    @include('admin._flash')

    @if($latestRun?->error && ! $latestRun->isBuilding())
        <div class="dui-alert dui-alert-error text-sm">{{ $latestRun->error }}</div>
    @endif

    @if($summary['total'] === 0)
        <section class="flex flex-1 flex-col items-center justify-center gap-3 p-10 text-center">
            <h2 class="text-lg font-semibold">Todavía no hay un repaso armado</h2>
            <p class="max-w-md text-sm text-base-content/70">Armalo y vas a poder ver, una por una, cada mascota encontrada o vista que la plataforma cruzó con {{ $pet->name ?: 'tu mascota' }}.</p>
        </section>
    @else
        <div class="flex min-h-0 flex-1 flex-col gap-2 lg:grid lg:grid-cols-[minmax(0,1fr)_22rem]">

            {{-- Stage --}}
            <section class="relative flex min-h-0 flex-1 flex-col overflow-hidden">

                {{-- Intro --}}
                <div x-show="phase === 'intro'" class="flex min-h-0 flex-1 flex-col items-center justify-center gap-4 overflow-y-auto p-4 text-center sm:gap-5 sm:p-6">
                    <template x-if="lostPhotos.length">
                        <img :src="lostPhotos[0].thumb" alt="" class="h-28 w-28 rounded-2xl object-cover shadow">
                    </template>
                    <div>
                        <p class="text-2xl font-bold">{{ $summary['total'] }} casos para repasar</p>
                        <p class="mt-1 text-sm text-base-content/60">Todo lo que la plataforma cruzó con <span x-text="lost.name"></span>, uno por uno.</p>
                    </div>
                    <p class="max-w-sm text-xs text-base-content/70 lg:hidden">
                        Los descartes salen de lo que cargó cada persona y pueden tener errores. <strong class="text-base-content">Tu ojo es la mejor doble verificación:</strong> si algo no te cierra, reservalo.
                    </p>
                    <div class="flex flex-wrap justify-center gap-2">
                        @if($summary['reviewed'] === 0)
                            <button type="button" @click="start('current')" class="dui-btn dui-btn-primary">Revisá cada caso</button>
                        @elseif($summary['remaining'] > 0)
                            <button type="button" @click="start('current', 'pending')" class="dui-btn dui-btn-primary">Seguí donde quedaste ({{ $summary['remaining'] }})</button>
                            <button type="button" @click="start('current')" class="dui-btn dui-btn-ghost">Ver todo desde el principio</button>
                        @else
                            <button type="button" @click="start('current')" class="dui-btn dui-btn-primary">Volver a ver todo</button>
                        @endif
                        @if($runsCount > 1)
                            <button type="button" @click="start('latest')" class="dui-btn dui-btn-ghost">Solo la última actualización</button>
                        @endif
                        @if($summary['pending_decisions'] > 0)
                            <button type="button" @click="start('current', 'decision')" class="dui-btn dui-btn-ghost">Solo los que esperan decisión</button>
                        @endif
                        @if($summary['spared'] > 0)
                            <button type="button" @click="start('current', 'spared')" class="dui-btn dui-btn-ghost">Mis reservados ({{ $summary['spared'] }})</button>
                        @endif
                    </div>
                </div>

                {{-- Movie --}}
                <div x-show="phase === 'playing'" x-cloak class="flex min-h-0 flex-1 flex-col p-1">
                    <template x-for="(item, i) in frames" :key="i">
                        <div x-show="i === index"
                             x-transition:enter="transition duration-300 ease-out motion-reduce:transition-none"
                             x-transition:enter-start="translate-x-3 opacity-0"
                             x-transition:enter-end="translate-x-0 opacity-100"
                             class="flex min-h-0 flex-1 flex-col">

                            <template x-if="item.type === 'slide'">
                                <div class="flex min-h-0 flex-1 flex-col gap-2">
                                    <div class="grid min-h-0 flex-1 grid-cols-2 grid-rows-1 gap-2 sm:gap-3">
                                        @include('pets.partials._case-review-photo', ['photos' => 'lostPhotos', 'index' => 'lostPhoto', 'label' => 'lost.name', 'reference' => 'lost.ref', 'side' => "'lost'"])
                                        @include('pets.partials._case-review-photo', ['photos' => 'item.items[0].photos', 'index' => 'theirPhoto', 'label' => "item.items[0].kind === 'seen' ? 'Avistaje' : 'Encontrado'", 'reference' => 'item.items[0].ref', 'side' => "'theirs'"])
                                    </div>
                                    @include('pets.partials._case-review-brief', ['subject' => 'item.items[0]'])
                                </div>
                            </template>

                            <template x-if="item.type === 'montage'">
                                <div class="flex min-h-0 flex-1 flex-col gap-2 sm:gap-3">
                                    <div class="flex flex-none items-baseline justify-between gap-2">
                                        <p class="text-sm font-semibold">
                                            <span x-text="item.items.length"></span>
                                            <span x-text="item.kind === 'seen' ? 'avistajes descartados' : 'encontrados descartados'"></span>
                                        </p>
                                        <p class="text-xs text-base-content/60">Seguí el recuadro · <span x-text="i === index ? cursor + 1 : 0"></span>/<span x-text="item.items.length"></span></p>
                                    </div>
                                    {{-- Phone: one large photo, the set as a strip that follows the scan --}}
                                    <div class="flex min-h-0 flex-1 flex-col gap-2 lg:hidden">
                                        <button type="button" @click="toggle()" class="relative min-h-0 w-full flex-1 overflow-hidden rounded-xl bg-base-200" :aria-label="playing ? 'Pausar' : 'Seguir'">
                                            <template x-if="i === index && tile?.photos.length">
                                                <div class="absolute inset-0">
                                                    @include('pets.partials._case-review-fade', ['photos' => 'tile.photos', 'index' => 'tilePhoto', 'size' => 'full', 'fit' => 'object-cover', 'dots' => true])
                                                </div>
                                            </template>
                                            <template x-if="i === index && tile && !tile.photos.length">
                                                <span class="absolute inset-0 flex items-center justify-center text-sm text-base-content/40">Sin foto visible</span>
                                            </template>
                                            <span x-show="!playing" class="absolute inset-x-0 top-2 mx-auto w-max rounded-full bg-black/60 px-3 py-1 text-xs text-white">En pausa</span>
                                        </button>
                                        <div class="-mx-1 flex flex-none gap-1.5 overflow-x-auto px-1 py-0.5">
                                            <template x-for="(tile, t) in item.items" :key="tile.id">
                                                <button type="button" @click="focusTile(t)"
                                                        x-effect="if (i === index && t === cursor) centerInStrip($el)"
                                                        class="relative h-10 w-10 flex-none overflow-hidden rounded-md bg-base-200 transition motion-reduce:transition-none"
                                                        :class="t === cursor ? 'ring-2 ring-primary' : ''"
                                                        :aria-label="(tile.ref ?? '') + ' ' + tile.title">
                                                    <template x-if="tile.photos.length">
                                                        <img :src="tile.photos[0].thumb" alt="" loading="lazy" class="h-full w-full object-cover"
                                                             :class="t === cursor ? '' : (tile.decision ? 'opacity-70 grayscale' : 'opacity-40 grayscale')">
                                                    </template>
                                                    <span x-show="tile.decision && t !== cursor" class="absolute right-0.5 top-0.5 h-2 w-2 rounded-full bg-success" aria-hidden="true"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <template x-if="i === index && tile">
                                            @include('pets.partials._case-review-brief', ['subject' => 'tile'])
                                        </template>
                                    </div>

                                    <div class="hidden min-h-0 flex-1 auto-rows-min grid-cols-6 content-start gap-2 overflow-y-auto p-1 lg:grid xl:grid-cols-8">
                                        <template x-for="(tile, t) in item.items" :key="tile.id">
                                            <button type="button" @click="focusTile(t)"
                                                    class="relative aspect-square overflow-hidden rounded-lg bg-base-200 transition duration-300 motion-reduce:transition-none"
                                                    :class="t === cursor ? 'z-10 scale-105 shadow-lg ring-4 ring-primary' : ''"
                                                    :aria-current="t === cursor"
                                                    :aria-label="(tile.ref ?? '') + ' ' + tile.title">
                                                <template x-if="tile.photos.length && t !== cursor">
                                                    <img :src="tile.photos[0].thumb" alt="" loading="lazy"
                                                         class="h-full w-full object-cover transition duration-300 motion-reduce:transition-none"
                                                         :class="tile.decision ? 'opacity-70 grayscale' : 'opacity-40 grayscale'">
                                                </template>
                                                <template x-if="tile.photos.length && t === cursor">
                                                    <div class="absolute inset-0">
                                                        @include('pets.partials._case-review-fade', ['photos' => 'tile.photos', 'index' => 'tilePhoto', 'size' => 'thumb', 'fit' => 'object-cover'])
                                                    </div>
                                                </template>
                                                <template x-if="!tile.photos.length">
                                                    <span class="flex h-full w-full items-center justify-center text-[10px] text-base-content/40">sin foto</span>
                                                </template>
                                                <span x-show="tile.decision && t !== cursor" class="absolute right-1 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-success text-[10px] text-success-content" aria-hidden="true">✓</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                    <p x-show="error" x-text="error" class="dui-alert dui-alert-error mt-2 text-sm"></p>
                </div>

                {{-- Summary --}}
                <div x-show="phase === 'summary'" x-cloak class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-4 sm:justify-center sm:gap-5 sm:p-6">
                    <template x-if="summary">
                        <div class="flex flex-col gap-5">
                            <div>
                                <h2 class="text-xl font-bold" x-show="summary.reviewed >= summary.total">
                                    Repasaste los <span x-text="summary.total"></span> casos que la plataforma analizó para <span x-text="lost.name"></span>.
                                </h2>
                                <h2 class="text-xl font-bold" x-show="summary.reviewed < summary.total">
                                    Repasaste <span x-text="summary.reviewed"></span> de los <span x-text="summary.total"></span> casos que la plataforma analizó para <span x-text="lost.name"></span>.
                                </h2>
                                <p class="mt-1 text-sm text-base-content/60" x-show="summary.pending_decisions > 0">
                                    Te quedan <strong x-text="summary.pending_decisions"></strong> casos que esperan tu decisión.
                                </p>
                                <p class="mt-1 text-sm text-base-content/60" x-show="summary.reviewed < summary.total && summary.pending_decisions < summary.total - summary.reviewed">
                                    Los que saltaste no cuentan como repasados.
                                </p>
                            </div>
                            <dl class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                <template x-for="tile in summaryTiles" :key="tile.key">
                                    <div class="rounded-box bg-base-200 p-2 sm:p-3">
                                        <dt class="text-xs text-base-content/60" x-text="tile.label"></dt>
                                        <dd class="mt-0.5 text-lg font-bold sm:text-2xl" x-text="summary[tile.key] + (tile.suffix ?? '')"></dd>
                                    </div>
                                </template>
                            </dl>
                            <div class="flex flex-col gap-2 text-sm lg:hidden">
                                <ul class="flex flex-wrap gap-1.5">
                                    <template x-for="reason in reasons" :key="reason.code">
                                        <li class="rounded-md bg-base-200 px-2 py-1 text-xs" x-show="reasonCount(reason.code) > 0"><span x-text="reason.label"></span>: <strong x-text="reasonCount(reason.code)"></strong></li>
                                    </template>
                                </ul>
                                <p class="text-xs text-warning" x-show="summary.without_photo > 0"><strong x-text="summary.without_photo"></strong> casos sin foto para comparar: ahí tu mirada vale más.</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" x-show="summary.remaining > 0" @click="replay('current', 'pending')" class="dui-btn dui-btn-primary dui-btn-sm">Seguir con los que faltan (<span x-text="summary.remaining"></span>)</button>
                                <button type="button" @click="replay('current')" class="dui-btn dui-btn-sm" :class="summary.remaining > 0 ? 'dui-btn-ghost' : 'dui-btn-primary'">Volver a ver todo</button>
                                <button type="button" x-show="summary.pending_decisions > 0" @click="replay('current', 'decision')" class="dui-btn dui-btn-ghost dui-btn-sm">Los que esperan decisión</button>
                                <button type="button" x-show="summary.spared > 0" @click="replay('current', 'spared')" class="dui-btn dui-btn-ghost dui-btn-sm">Mis reservados</button>
                            </div>
                        </div>
                    </template>
                    <p x-show="!summary" class="text-base-content/60">Terminaste el repaso.</p>
                </div>
            </section>

            {{-- Side panel --}}
            <aside class="hidden min-h-0 flex-col overflow-hidden lg:flex">
                <div x-show="phase === 'intro'" class="flex flex-col gap-3 overflow-y-auto p-4 text-sm">
                    <h2 class="font-semibold">Antes de empezar</h2>
                    <p class="text-base-content/70">
                        Los descartes se basan en lo que cargó cada persona: especie, sexo, fechas y lugar. Pueden tener errores.
                        <strong class="text-base-content">Tu ojo es la mejor doble verificación.</strong>
                    </p>
                    <ul class="flex flex-col gap-2 text-base-content/70">
                        <li class="rounded-lg bg-base-200 p-2.5">Los avistajes van primero: el tiempo importa.</li>
                        <li class="rounded-lg bg-base-200 p-2.5">Si las fotos se parecen, el repaso se detiene para que decidas.</li>
                        <li class="rounded-lg bg-base-200 p-2.5">Los descartes claros pasan en una grilla: seguí el recuadro con la vista.</li>
                        <li class="rounded-lg bg-base-200 p-2.5">Si algo no te cierra, reservalo y lo miramos con más detalle.</li>
                    </ul>
                    <p class="hidden text-xs text-base-content/50 lg:block">Atajos: espacio · ← → · R reservar · D sigue descartado</p>
                </div>

                <template x-if="phase === 'playing' && slide">
                    @include('pets.partials._case-review-panel')
                </template>

                <template x-if="phase === 'playing' && tile">
                    <div class="hidden flex-col gap-3 overflow-y-auto p-4 lg:flex" aria-live="polite">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-base-content/50">Revisando</span>
                            <span class="text-xs text-base-content/60" x-text="tile.similarity.label"></span>
                        </div>
                        <p x-show="standsOut(tile)" class="rounded-lg bg-warning/15 px-2 py-1 text-xs font-medium text-warning-content">Más parecida que el resto: mirala con atención.</p>
                        <template x-if="tile.photos.length">
                            <div class="relative aspect-square w-full overflow-hidden rounded-lg bg-base-200">
                                @include('pets.partials._case-review-fade', ['photos' => 'tile.photos', 'index' => 'tilePhoto', 'size' => 'full', 'fit' => 'object-cover', 'dots' => true])
                            </div>
                        </template>
                        <button type="button" x-show="tile.ref" @click="copy(tile.ref)"
                                class="self-start rounded-md bg-primary/10 px-2 py-0.5 font-mono text-sm font-bold text-primary hover:bg-primary/20"
                                :title="'Copiar ' + tile.ref"
                                x-text="copied === tile.ref ? 'Copiado ✓' : tile.ref"></button>
                        <div>
                            <p class="font-semibold" x-text="tile.title"></p>
                            <p class="text-xs text-base-content/60" x-text="tile.place"></p>
                        </div>
                        <ul class="flex flex-col gap-1.5">
                            <template x-for="reason in tile.reasons" :key="reason.code">
                                <li class="rounded-lg bg-base-200 px-3 py-2 text-sm">
                                    <span class="font-semibold" x-text="reason.label"></span>
                                    <span class="block text-base-content/70" x-text="reason.text"></span>
                                </li>
                            </template>
                        </ul>
                        <p class="text-xs text-base-content/50">¿Ves algo? Tocá el recuadro para pausar y mirarlo.</p>
                    </div>
                </template>

                <div x-show="phase === 'summary' && summary" x-cloak class="flex flex-col gap-3 overflow-y-auto p-4 text-sm">
                    <h2 class="font-semibold">Por qué se descartaron</h2>
                    <ul class="flex flex-col gap-1.5">
                        <template x-for="reason in reasons" :key="reason.code">
                            <li class="flex items-center justify-between rounded-lg bg-base-200 px-3 py-2" x-show="reasonCount(reason.code) > 0">
                                <span x-text="reason.label"></span>
                                <strong x-text="reasonCount(reason.code)"></strong>
                            </li>
                        </template>
                    </ul>
                    <p class="text-xs text-base-content/50">Un caso puede tener más de un motivo. Todos salen de lo que cargó cada persona.</p>
                    <div class="dui-alert dui-alert-warning text-sm" x-show="summary?.without_photo > 0">
                        <span><strong x-text="summary?.without_photo"></strong> casos no tienen una foto que podamos comparar. Ahí tu mirada vale más.</span>
                    </div>
                    <p class="text-xs text-base-content/60">Tiempo de repaso: <span x-text="duration(summary?.seconds_watched)"></span></p>
                    <p class="text-xs text-base-content/60" x-show="summary?.new_since > 0">Hay <strong x-text="summary?.new_since"></strong> casos nuevos: actualizá la revisión para seguir.</p>
                </div>
            </aside>
        </div>

        {{-- Transport dock --}}
        <footer x-show="phase === 'playing'" x-cloak class="flex flex-none flex-col gap-1.5 px-1 py-1 sm:gap-2">
            <div class="relative h-1.5 overflow-hidden rounded-full bg-base-200" aria-hidden="true">
                <div class="h-full rounded-full bg-primary transition-[width] duration-300 motion-reduce:transition-none" :style="`width: ${progress}%`"></div>
                <template x-for="marker in markers" :key="marker.index">
                    <button type="button" class="absolute top-0 h-full w-1" :class="marker.done ? 'bg-success' : 'bg-warning'" :style="`left: ${marker.at}%`" @click="jumpTo(marker.index)" aria-label="Ir al caso que espera decisión"></button>
                </template>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="dui-join">
                    <button type="button" @click="back()" class="dui-btn dui-btn-sm dui-join-item" aria-label="Anterior">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                    </button>
                    <button type="button" @click="toggle()" class="dui-btn dui-btn-sm dui-btn-primary dui-join-item w-24" x-text="playing ? 'Pausa' : 'Seguir'"></button>
                    <button type="button" @click="forward()" class="dui-btn dui-btn-sm dui-join-item" aria-label="Siguiente">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </button>
                </div>
                <div class="dui-join">
                    <template x-for="option in [1, 2, 4]" :key="option">
                        <button type="button" @click="setSpeed(option)" class="dui-btn dui-btn-sm dui-join-item" :class="speed === option ? 'dui-btn-active' : 'dui-btn-ghost'" x-text="option + '×'"></button>
                    </template>
                </div>
                <span class="text-xs tabular-nums text-base-content/60"><span x-text="played"></span> / <span x-text="total"></span></span>
                <button type="button" @click="nextDecision()" class="dui-btn dui-btn-ghost dui-btn-sm ms-auto"><span class="hidden sm:inline">Próximo que espera decisión</span><span class="sm:hidden">Próxima decisión</span> →</button>
            </div>
            <div class="flex gap-2 lg:hidden" x-show="slide">
                <template x-if="slide?.needs_decision">
                    <button type="button" @click="discard()" class="dui-btn dui-btn-sm flex-1">Sigue descartado</button>
                </template>
                <button type="button" @click="spare()" class="dui-btn dui-btn-sm flex-1"
                        :class="slide?.decision === 'spared' ? 'dui-btn-warning' : 'dui-btn-primary'"
                        x-text="slide?.decision === 'spared' ? 'Reservado ✓' : 'Reservar'"></button>
            </div>
        </footer>

        {{-- Lightbox --}}
        <div x-show="lightbox" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" @click.self="lightbox = null">
            <button type="button" class="dui-btn dui-btn-circle dui-btn-ghost absolute right-4 top-4 text-white" @click="lightbox = null" aria-label="Cerrar">&times;</button>
            <div class="grid w-full max-w-6xl grid-cols-1 gap-4 sm:grid-cols-2">
                <figure class="text-center">
                    <img :src="lostPhotos[lostPhoto]?.full" alt="" class="mx-auto max-h-[75vh] rounded-lg object-contain">
                    <figcaption class="mt-2 text-sm text-white/80"><span x-text="lost.name"></span> <span class="font-mono" x-text="lost.ref"></span> · <button type="button" class="underline" @click="showPhoto('lost', 1)" x-show="lostPhotos.length > 1">otra foto</button></figcaption>
                </figure>
                <figure class="text-center">
                    <img :src="theirPhotos[theirPhoto]?.full" alt="" class="mx-auto max-h-[75vh] rounded-lg object-contain">
                    <figcaption class="mt-2 text-sm text-white/80"><span class="font-mono" x-text="slide?.ref"></span> <span x-text="slide?.title"></span> · <button type="button" class="underline" @click="showPhoto('theirs', 1)" x-show="theirPhotos.length > 1">otra foto</button></figcaption>
                </figure>
            </div>
        </div>
    @endif
</div>
@endsection
