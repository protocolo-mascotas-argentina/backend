{{-- The only job of a newcomer's panel: get their first report published --}}
<section x-data="{ choice: null, routes: @js($reportRoutes), support: @js($supportLinks) }">
    <h2 class="text-xl font-bold sm:text-2xl">¿Qué necesitás hacer?</h2>
    <p class="mt-1 text-sm text-base-content/60">Publicar es gratis y tu reporte queda visible para toda la comunidad.</p>

    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
        <x-dashboard.action-tile
            as="button"
            title="Perdí mi mascota"
            description="Publicá la búsqueda"
            icon="search"
            tone="primary"
            class="w-full text-left"
            x-on:click="choice = choice === 'lost' ? null : 'lost'"
            x-bind:aria-expanded="choice === 'lost'"
            x-bind:class="choice === 'lost' && 'border-primary ring-2 ring-primary/30'" />

        <x-dashboard.action-tile
            as="button"
            title="Encontré una mascota"
            description="Está conmigo, busco a su familia"
            icon="heart"
            tone="success"
            class="w-full text-left"
            x-on:click="choice = choice === 'found' ? null : 'found'"
            x-bind:aria-expanded="choice === 'found'"
            x-bind:class="choice === 'found' && 'border-success ring-2 ring-success/30'" />

        <x-dashboard.action-tile
            title="Vi una mascota suelta"
            description="La vi pero no la retuve"
            icon="eye"
            tone="info"
            :href="$reportRoutes['seen']" />
    </div>

    <div x-show="choice" x-cloak x-transition class="dui-card mt-3 border border-base-300 bg-base-100 p-4 shadow-sm">
        <p class="font-semibold">¿Es un perro o un gato?</p>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:max-w-md">
            <a x-bind:href="choice && routes[choice].dog" class="dui-btn dui-btn-outline">🐶 Es un perro</a>
            <a x-bind:href="choice && routes[choice].cat" class="dui-btn dui-btn-outline">🐱 Es un gato</a>
        </div>
    </div>

    @if ($supportLinks)
        <div class="mt-6 flex flex-col gap-3 rounded-box border border-base-300 bg-base-100/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <x-dashboard.icon name="chat" class="h-6 w-6 text-success" />
                <div>
                    <p class="text-sm font-medium">¿Te trabaste?</p>
                    <p class="text-xs text-base-content/60">Escribinos y te ayudamos a publicar.</p>
                </div>
            </div>
            <a href="{{ $supportLinks['default'] }}"
               x-bind:href="support[choice ?? 'default']"
               target="_blank"
               rel="noopener"
               class="dui-btn dui-btn-success dui-btn-sm">Pedir ayuda por WhatsApp</a>
        </div>
    @endif
</section>
