@props([
    'submitLabel' => 'Publicar aviso',
])

{{--
    Navigation for the pet form wizard: sticky at the bottom of the viewport so
    the next action is always in reach on a phone. The forward action is the
    first-class button — it takes the width, back stays quiet beside it.

    The instructions step walks a deck of cards, so it carries its own buttons
    and this bar steps aside rather than showing a second «Continuar».
--}}
<div x-show="current !== 'instrucciones'"
     class="sticky bottom-0 z-20 -mx-4 mt-8 border-t border-gray-100 bg-white/95 px-4 py-3 backdrop-blur dark:border-gray-700 dark:bg-gray-800/95 sm:-mx-8 sm:px-8 sm:py-4">
    <div class="flex items-center gap-3">
        <button type="button"
                x-show="index > 0"
                @click="back()"
                class="dui-btn dui-btn-ghost dui-btn-md h-14 min-h-14 px-3 text-base font-medium text-gray-500 dark:text-gray-400">
            ← <span class="hidden sm:inline">Atrás</span>
        </button>

        <button type="button"
                x-show="!isLast"
                @click="next()"
                class="dui-btn dui-btn-primary dui-btn-lg h-14 min-h-14 flex-1 text-base font-bold shadow-md sm:text-lg">
            Continuar →
        </button>

        <button type="submit"
                id="submitForm"
                x-show="isLast"
                x-cloak
                :disabled="submitting || submitState === 'done'"
                class="dui-btn dui-btn-primary dui-btn-lg h-14 min-h-14 flex-1 gap-2 text-base font-bold shadow-md sm:text-lg">
            <span x-show="submitting" x-cloak class="dui-loading dui-loading-spinner dui-loading-sm"></span>
            <span x-show="submitState === 'done'" x-cloak>✓</span>
            <span x-text="submitState === 'sending' ? 'Publicando...' : (submitState === 'done' ? 'Publicado' : @js($submitLabel))"></span>
        </button>
    </div>

    {{-- What the wait is doing, so it never looks stuck --}}
    <div x-show="submitStage" x-cloak class="mt-2 flex items-center gap-2 text-sm"
         :class="submitState === 'done' ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400'">
        <span x-text="submitStage"></span>
    </div>

    <p x-show="stepError && ! submitting" x-cloak x-text="stepError"
       class="mt-2 text-sm font-medium text-red-600 dark:text-red-400"></p>
</div>
