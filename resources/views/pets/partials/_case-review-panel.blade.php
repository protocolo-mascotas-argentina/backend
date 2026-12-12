{{-- Side panel for a full slide in "Repaso caso por caso": what this post is, why the engine ruled it out, and the decision. --}}
<div class="flex min-h-0 flex-1 flex-col">
    <div class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-4">
        <div class="flex flex-wrap gap-1.5">
            <span x-show="slide.urgent" class="dui-badge dui-badge-error dui-badge-sm font-semibold">Urgente</span>
            <span x-show="slide.tier === 'rescued'" class="dui-badge dui-badge-warning dui-badge-sm">Descartado, pero las fotos se parecen</span>
            <span x-show="slide.tier === 'kept'" class="dui-badge dui-badge-success dui-badge-sm">En seguimiento</span>
            <span x-show="slide.changed" class="dui-badge dui-badge-ghost dui-badge-sm">Cambió desde entonces</span>
            <span x-show="!slide.available" class="dui-badge dui-badge-ghost dui-badge-sm">Ya no disponible</span>
        </div>

        <div>
            <button type="button" x-show="slide.ref" @click="copy(slide.ref)"
                    class="rounded-md bg-primary/10 px-2 py-0.5 font-mono text-sm font-bold text-primary hover:bg-primary/20"
                    :title="'Copiar ' + slide.ref + ' para compartir o consultar'"
                    x-text="copied === slide.ref ? 'Copiado ✓' : slide.ref"></button>
            <h3 class="mt-1.5 font-semibold" x-text="slide.title"></h3>
            <p class="text-xs text-base-content/60" x-text="slide.place"></p>
        </div>

        <div>
            <div class="flex items-center justify-between text-sm">
                <span class="font-medium" x-text="slide.similarity.label"></span>
            </div>
            <progress class="dui-progress dui-progress-primary mt-1.5 h-1.5 w-full" max="100" :value="slide.similarity.level ?? 0" x-show="slide.similarity.level !== null"></progress>
        </div>

        <div x-show="slide.reasons.length">
            <p class="text-xs font-semibold uppercase tracking-wide text-base-content/50">Por qué se descartó</p>
            <ul class="mt-2 flex flex-col gap-1.5">
                <template x-for="reason in slide.reasons" :key="reason.code">
                    <li class="rounded-lg bg-base-200 px-3 py-2 text-sm">
                        <span class="font-semibold" x-text="reason.label"></span>
                        <span class="block text-base-content/70" x-text="reason.text"></span>
                    </li>
                </template>
            </ul>
            <p class="mt-2 text-xs text-base-content/50">¿Esto está mal? Los datos los carga cada persona. Si ves algo distinto, reservalo.</p>
        </div>

        <template x-if="slide.pair">
            <a :href="slide.pair.url" class="rounded-lg bg-success/10 px-3 py-2 text-sm hover:bg-success/20">
                <span class="font-mono font-semibold" x-text="slide.pair.ref"></span>
                <span x-text="slide.pair.case ? ' · Posible coincidencia: ' + slide.pair.case : ' · Ver la posible coincidencia'"></span>
                <span x-show="slide.pair.votes !== 0" x-text="' · ' + slide.pair.votes + ' votos'"></span>
                <span x-show="slide.pair.dismissed"> · la descartaste</span>
            </a>
        </template>

        <details class="text-sm" x-show="slide.traits.length">
            <summary class="cursor-pointer text-base-content/70">Rasgos lado a lado</summary>
            <dl class="mt-2 grid grid-cols-[auto_1fr_1fr] gap-x-3 gap-y-1 text-xs">
                <template x-for="row in slide.traits" :key="row.label">
                    <div class="contents">
                        <dt class="text-base-content/50" x-text="row.label"></dt>
                        <dd x-text="row.lost"></dd>
                        <dd :class="row.status === 'differ' ? 'text-warning' : ''" x-text="row.found"></dd>
                    </div>
                </template>
            </dl>
        </details>

        <template x-if="staff && slide.staff">
            <div class="text-xs text-base-content/50">
                <button type="button" class="underline" @click="details = !details">detalles</button>
                <dl x-show="details" class="mt-1 grid grid-cols-2 gap-x-2">
                    <dt>Foto</dt><dd x-text="slide.staff.photo_score ?? '—'"></dd>
                    <dt>Rasgos</dt><dd x-text="slide.staff.trait_match ?? '—'"></dd>
                    <dt>Comparación</dt><dd x-text="slide.staff.comparison_id ?? '—'"></dd>
                    <dt>Publicación</dt><dd x-text="slide.staff.counterpart"></dd>
                </dl>
            </div>
        </template>
    </div>

    <div class="flex flex-none flex-col gap-2 border-t border-base-300 p-3">
        <div class="hidden gap-2 lg:flex">
            <template x-if="slide.needs_decision">
                <button type="button" @click="discard()" class="dui-btn dui-btn-sm flex-1">Sigue descartado</button>
            </template>
            <button type="button" @click="spare()" class="dui-btn dui-btn-sm flex-1"
                    :class="slide.decision === 'spared' ? 'dui-btn-warning' : 'dui-btn-primary'"
                    x-text="slide.decision === 'spared' ? 'Reservado ✓' : 'Reservar'"></button>
        </div>
        <a x-show="slide.url" :href="slide.url" target="_blank" rel="noopener" class="text-center text-xs text-primary hover:underline">Abrir la publicación</a>
    </div>
</div>
