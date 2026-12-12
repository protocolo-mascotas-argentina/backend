{{--
    Phones only: what the side panel says on desktop, squeezed under the
    photos of "Repaso caso por caso". `$subject` is the Alpine expression of
    the slide or montage tile on screen. It scrolls on its own when long, so
    the review keeps fitting one screen.
--}}
<div class="flex max-h-[30%] flex-none flex-col gap-1.5 overflow-y-auto lg:hidden" aria-live="polite">
    <div class="flex items-center gap-2">
        <span x-show="{{ $subject }}.urgent" class="dui-badge dui-badge-error dui-badge-xs font-semibold">Urgente</span>
        <span x-show="{{ $subject }}.tier === 'rescued'" class="dui-badge dui-badge-warning dui-badge-xs">Fotos parecidas</span>
        <span x-show="{{ $subject }}.tier === 'kept'" class="dui-badge dui-badge-success dui-badge-xs">En seguimiento</span>
        <p class="min-w-0 flex-1 truncate text-sm font-semibold" x-text="{{ $subject }}.title"></p>
        <button type="button" x-show="{{ $subject }}.ref" @click="copy({{ $subject }}.ref)"
                class="flex-none rounded bg-primary/10 px-1.5 py-0.5 font-mono text-xs font-bold text-primary"
                x-text="copied === {{ $subject }}.ref ? 'Copiado ✓' : {{ $subject }}.ref"></button>
    </div>
    <p x-show="standsOut({{ $subject }})" class="text-xs font-medium text-warning">Más parecida que el resto: mirala con atención.</p>
    <p class="truncate text-xs text-base-content/60"><span x-text="{{ $subject }}.similarity.label"></span><span x-show="{{ $subject }}.place" x-text="' · ' + {{ $subject }}.place"></span></p>
    <ul class="flex flex-col gap-1">
        <template x-for="reason in {{ $subject }}.reasons" :key="reason.code">
            <li class="rounded-md bg-base-200 px-2 py-1 text-xs leading-snug"><span class="font-semibold" x-text="reason.label"></span> · <span x-text="reason.text"></span></li>
        </template>
    </ul>
    <template x-if="{{ $subject }}.pair">
        <a :href="{{ $subject }}.pair.url" class="text-xs text-primary underline">
            <span class="font-mono" x-text="{{ $subject }}.pair.ref"></span> · Ver la posible coincidencia
        </a>
    </template>
</div>
