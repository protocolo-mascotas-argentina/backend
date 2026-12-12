@include('dashboard._stats')

{{-- Primary: the published search itself --}}
@foreach ($posts as $post)
    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
            @if ($post['thumb'])
                <img src="{{ $post['thumb'] }}" alt="{{ $post['name'] }}" loading="lazy"
                     class="h-20 w-20 shrink-0 rounded-2xl object-cover" />
            @else
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-base-200 text-base-content/30">
                    <x-dashboard.icon name="paw" class="h-8 w-8" />
                </span>
            @endif

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold">{{ $post['name'] }}</h2>
                    @if ($post['coManaged'])
                        <span class="dui-badge dui-badge-info dui-badge-sm">Co-gestionás</span>
                    @endif
                    <span class="dui-badge dui-badge-error dui-badge-sm">Perdido</span>
                </div>

                @if ($post['details'])
                    <p class="mt-1 text-sm text-base-content/70">{{ $post['details'] }}</p>
                @endif

                <p class="text-xs text-base-content/50">
                    @if ($post['lostAt'])
                        Se perdió el {{ $post['lostAt'] }}
                        @if ($post['searchDays'] !== null)
                            · {{ $post['searchDays'] }} días de búsqueda
                        @endif
                    @endif
                    @if ($post['expiresAt'])
                        · {{ $post['expired'] ? 'Venció el' : 'Vence el' }} {{ $post['expiresAt'] }}
                    @endif
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ $post['url'] }}" class="dui-btn dui-btn-primary dui-btn-sm">Ver publicación</a>

                @if ($post['matchesCount'] > 0)
                    <a href="{{ $post['matchesUrl'] }}" class="dui-btn dui-btn-outline dui-btn-sm">
                        Coincidencias ({{ $post['matchesCount'] }})
                    </a>
                @endif

                <a href="{{ $post['journeyUrl'] }}" class="dui-btn dui-btn-outline dui-btn-sm">Recorrido</a>

                <a href="{{ $post['reunionUrl'] }}"
                   class="dui-btn dui-btn-sm gap-1 border border-pink-400/60 bg-base-100 text-base-content hover:border-pink-500 hover:bg-pink-500/10">
                    <svg class="h-4 w-4 text-pink-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></svg>
                    Avisar el reencuentro
                </a>
            </div>
        </div>

        @include('dashboard._post-visitors', ['visitors' => $post['visitors']])

        @include('dashboard._post-velitas', ['velitas' => $post['velitas']])

        @include('dashboard._post-reach', ['reach' => $post['reach'] ?? null])

        @if ($post['journey'])
            <div class="border-t border-base-300 px-4 py-3 sm:px-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm text-base-content/70">
                        Recorrido de búsqueda · {{ $post['journey']['done'] }} de {{ $post['journey']['total'] }} pasos
                    </span>
                    @if ($post['journey']['currentPhase'])
                        <span class="dui-badge dui-badge-sm {{ $post['journey']['currentPhase']->accent() }}">
                            {{ $post['journey']['currentPhase']->label() }}
                        </span>
                    @endif
                </div>

                <progress class="dui-progress dui-progress-primary mt-2 w-full"
                          value="{{ $post['journey']['percent'] }}" max="100"></progress>

                @if ($post['journey']['nextStep'])
                    <a href="{{ $post['journeyUrl'] }}#paso-{{ $post['journey']['nextStep']['id'] }}"
                       class="mt-2 inline-block text-sm font-bold text-primary hover:underline">
                        Sigue: {{ $post['journey']['nextStep']['title'] }}
                    </a>
                @endif
            </div>
        @endif
    </div>
@endforeach

@if ($possibleSightings !== [])
    <x-dashboard.panel
        title="Avistajes posibles"
        subtitle="Personas que vieron por la calle una mascota parecida a la tuya. Los recientes son urgentes.">
        <div class="flex flex-col gap-1">
            @foreach ($possibleSightings as $sighting)
                <x-dashboard.row
                    icon="eye"
                    :title="$sighting['title']"
                    :meta="$sighting['meta']"
                    :href="$sighting['url']"
                    :thumb="$sighting['thumb']"
                    :badge="$sighting['badge']"
                    :badge-tone="$sighting['tone']" />
            @endforeach
        </div>
    </x-dashboard.panel>
@endif

<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <x-dashboard.panel
        title="Coincidencias sugeridas"
        subtitle="Mascotas encontradas con características parecidas">
        <div class="flex flex-col gap-1">
            @forelse ($matches as $match)
                <x-dashboard.row
                    :title="$match['title']"
                    :meta="$match['meta']"
                    :href="$match['url']"
                    :thumb="$match['thumb']"
                    :badge="$match['badge']"
                    :badge-tone="$match['tone']" />
            @empty
                <x-dashboard.empty
                    icon="sparkles"
                    title="Todavía no hay coincidencias sugeridas"
                    description="Cada mascota encontrada que se publica se compara automáticamente con tu búsqueda." />
            @endforelse
        </div>

        @if ($matches !== [])
            <p class="mt-3 text-xs text-base-content/50">
                Son sugerencias automáticas por características y cercanía. Revisá cada una antes de sacar conclusiones.
            </p>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel
        title="Avistamientos vinculados"
        subtitle="Reportes que se asociaron a tu publicación">
        <div class="flex flex-col gap-1">
            @forelse ($sightings as $sighting)
                <x-dashboard.row icon="eye" :title="$sighting['title']" :meta="$sighting['meta']" />
            @empty
                <x-dashboard.empty
                    icon="eye"
                    title="Sin avistamientos vinculados"
                    description="Acá vas a ver los reportes de avistamiento que se asocien a tu búsqueda." />
            @endforelse
        </div>
    </x-dashboard.panel>
</div>

{{-- Secondary: context and difusión, deliberately muted --}}
<section class="flex flex-col gap-3 text-base-content/60">
    <div class="dui-card flex flex-row flex-wrap items-center justify-between gap-3 border border-base-300 bg-base-100/60 px-4 py-3">
        <p class="text-sm">
            <span class="font-medium text-base-content/70">{{ $messagesCount }}</span>
            {{ $messagesCount === 1 ? 'mensaje recibido' : 'mensajes recibidos' }} en tus publicaciones
        </p>
        <a href="{{ route('inbox.index') }}" class="text-xs text-base-content/60 underline hover:text-primary">Abrir bandeja</a>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-1 text-xs">
        <span class="text-base-content/40">Difundir:</span>
        <a href="{{ route('poster-studio.index') }}" class="text-base-content/60 hover:text-primary hover:underline">Generador de carteles</a>
        <a href="{{ route('local-network.index') }}" class="text-base-content/60 hover:text-primary hover:underline">Redes locales</a>
        <a href="{{ route('gatherings.index') }}" class="text-base-content/60 hover:text-primary hover:underline">Agrupaciones</a>
    </div>
</section>
