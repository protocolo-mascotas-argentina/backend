@include('dashboard._stats')

{{-- Primary: the pet currently under this person's care --}}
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
                    <span class="dui-badge dui-badge-info dui-badge-sm">En tránsito</span>
                </div>

                @if ($post['details'])
                    <p class="mt-1 text-sm text-base-content/70">{{ $post['details'] }}</p>
                @endif

                <p class="text-xs text-base-content/50">
                    @if ($post['foundAt'])
                        La encontraste el {{ $post['foundAt'] }}
                        @if ($post['transitDays'] !== null)
                            · {{ $post['transitDays'] }} días en tránsito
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
                        Búsquedas parecidas ({{ $post['matchesCount'] }})
                    </a>
                @endif

                <a href="{{ $post['reunionUrl'] }}"
                   class="dui-btn dui-btn-sm gap-1 border border-pink-400/60 bg-base-100 text-base-content hover:border-pink-500 hover:bg-pink-500/10">
                    <svg class="h-4 w-4 text-pink-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></svg>
                    Avisar el reencuentro
                </a>
            </div>
        </div>

        @include('dashboard._post-visitors', ['visitors' => $post['visitors']])

        @include('dashboard._post-velitas', ['velitas' => $post['velitas']])
    </div>
@endforeach

<x-dashboard.panel
    title="Búsquedas parecidas"
    subtitle="Familias que publicaron una búsqueda con características similares">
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
                title="Todavía no hay búsquedas parecidas"
                description="Tu publicación se compara automáticamente con cada búsqueda activa." />
        @endforelse
    </div>

    @if ($matches !== [])
        <p class="mt-3 text-xs text-base-content/50">
            Son sugerencias automáticas por características y cercanía. Antes de entregar la mascota,
            verificá la identidad de quien la reclama.
        </p>
    @endif
</x-dashboard.panel>

{{-- Secondary: context, deliberately muted --}}
<section class="flex flex-col gap-3 text-base-content/60">
    <div class="dui-card flex flex-row flex-wrap items-center justify-between gap-3 border border-base-300 bg-base-100/60 px-4 py-3">
        <p class="text-sm">
            <span class="font-medium text-base-content/70">{{ $messagesCount }}</span>
            {{ $messagesCount === 1 ? 'mensaje recibido' : 'mensajes recibidos' }} en tus publicaciones
        </p>
        <a href="{{ route('inbox.index') }}" class="text-xs text-base-content/60 underline hover:text-primary">Abrir bandeja</a>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-1 text-xs">
        <span class="text-base-content/40">Explorar:</span>
        <a href="{{ route('listing.lost.index') }}" class="text-base-content/60 hover:text-primary hover:underline">Mascotas perdidas</a>
        <a href="{{ route('local-network.index') }}" class="text-base-content/60 hover:text-primary hover:underline">Redes locales</a>
        <a href="{{ route('gatherings.index') }}" class="text-base-content/60 hover:text-primary hover:underline">Agrupaciones</a>
    </div>
</section>
