@props([
    'pet',
    'tags' => [],
    'suggestions' => [],
])

{{--
    Inline tag picker for staff. It starts collapsed showing the current tags,
    so the profile reads the same as it does for everyone else until someone
    with the permission chooses to edit.

    Typing filters the existing vocabulary; only a tag that already exists can
    be committed, so the field suggests rather than creates.
--}}
<div x-data="petTagEditor(@js([
    'tags' => array_values($tags),
    'available' => array_values($suggestions),
    'endpoint' => route('pet.tags.update', $pet),
    'max' => 20,
]))" class="mt-2">
    <div class="flex flex-wrap items-center gap-2">
        <template x-for="tag in tags" :key="tag">
            <span class="dui-badge dui-badge-secondary dui-badge-outline gap-1 font-medium">
                <span x-text="tag"></span>
                <button type="button" x-show="editing" class="hover:text-error" @click="remove(tag)"
                        :aria-label="`Quitar ${tag}`">✕</button>
            </span>
        </template>

        <span x-show="tags.length === 0" class="text-sm text-base-content/50">Sin etiquetas</span>

        <button type="button" class="dui-btn dui-btn-ghost dui-btn-xs" @click="toggle()">
            <span x-show="! editing">Editar etiquetas</span>
            <span x-show="editing" x-cloak>Listo</span>
        </button>
    </div>

    <div x-show="editing" x-cloak class="mt-3 flex flex-col gap-2">
        @if (count($suggestions) === 0)
            <p class="text-sm text-base-content/60">
                Todavía no hay etiquetas creadas. Se administran desde el panel de etiquetas.
            </p>
        @else
            <div class="flex flex-wrap items-start gap-2">
                <div class="relative w-full max-w-xs" @click.outside="closeList()">
                    <input type="text"
                           x-model="query"
                           x-ref="input"
                           role="combobox"
                           aria-autocomplete="list"
                           :aria-expanded="open"
                           placeholder="Buscar etiqueta…"
                           autocomplete="off"
                           class="dui-input dui-input-bordered dui-input-sm w-full"
                           @focus="openList()"
                           @input="openList()"
                           @keydown.down.prevent="move(1)"
                           @keydown.up.prevent="move(-1)"
                           @keydown.enter.prevent="commit()"
                           @keydown.escape="closeList()">

                    <ul x-show="open && matches.length > 0" x-cloak
                        class="dui-menu absolute z-30 mt-1 max-h-60 w-full flex-nowrap overflow-y-auto rounded-lg border border-base-300 bg-base-100 p-1 shadow-lg">
                        <template x-for="(tag, index) in matches" :key="tag">
                            <li>
                                <button type="button"
                                        class="w-full justify-start text-left"
                                        :class="index === highlighted ? 'dui-active' : ''"
                                        @mouseenter="highlighted = index"
                                        @click="add(tag)"
                                        x-text="tag"></button>
                            </li>
                        </template>
                    </ul>
                </div>

                <button type="button" class="dui-btn dui-btn-primary dui-btn-sm" @click="save()"
                        :disabled="saving || ! dirty">
                    <span x-show="! saving">Guardar</span>
                    <span x-show="saving" x-cloak>Guardando…</span>
                </button>
            </div>

            <p x-show="open && query.trim() !== '' && matches.length === 0" x-cloak
               class="text-xs text-base-content/50">
                No hay ninguna etiqueta con ese nombre. Se crean desde el panel de etiquetas.
            </p>

            <p x-show="selectable.length === 0" x-cloak class="text-xs text-base-content/50">
                Ya están aplicadas todas las etiquetas disponibles.
            </p>

            <p class="text-xs text-base-content/50">
                Sólo se pueden aplicar etiquetas existentes. Hasta 20 por mascota.
            </p>
        @endif

        <p x-show="error" x-cloak x-text="error" class="text-xs font-medium text-error"></p>
    </div>
</div>
