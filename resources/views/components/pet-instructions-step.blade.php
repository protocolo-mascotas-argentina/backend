@props(['set'])

{{--
    First step of the posting wizard: what the family has to know before the
    form opens. One card at a time — a wall of cards gets scrolled past, a
    single card gets read. The last one carries the tick that unlocks the form.

    The card is a solid block of the post type's colour with white type on it,
    so it reads as a message and not as another form panel. Both variants are
    written out in full because Tailwind only sees class names that appear
    literally in a Blade file — an interpolated hue would ship unstyled.
--}}
<section data-step="instrucciones"
         x-show="current === 'instrucciones'"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="flex flex-col gap-5">

    <header class="mx-auto w-full max-w-lg">
        <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $set->headline }}</h2>
        @if($set->subheadline)
            <p class="mt-1 text-sm leading-6 text-gray-500 dark:text-gray-400">{{ $set->subheadline }}</p>
        @endif
    </header>

    <div x-data="{
             cardIndex: 0,
             cardCount: {{ $set->items->count() }},
             accepted: {{ old('instructions_accepted') ? 'true' : 'false' }},
             get onLastCard() { return this.cardIndex >= this.cardCount - 1; },
             nextCard() { if (! this.onLastCard) { this.cardIndex++; } },
             prevCard() { if (this.cardIndex > 0) { this.cardIndex--; } },
         }"
         class="flex flex-col gap-6">

        {{--
            Every card is rendered into the same grid cell, so the deck is as
            tall as its tallest card and nothing below it moves when the family
            pages through. Hidden cards are made invisible rather than removed,
            which is what keeps that height stable.
        --}}
        <div class="mx-auto grid w-full max-w-lg">
            @foreach($set->items as $item)
                <div data-instruction-card="{{ $loop->iteration }}"
                     :aria-hidden="cardIndex !== {{ $loop->index }}"
                     :class="cardIndex === {{ $loop->index }} ? 'opacity-100 translate-x-0' : 'invisible opacity-0 translate-x-3'"
                     @class([
                         'col-start-1 row-start-1 flex min-h-[21rem] w-full flex-col justify-center gap-6 rounded-2xl p-7 text-white shadow-lg transition-all duration-200 ease-out sm:aspect-square sm:p-10',
                         'bg-rose-600 dark:bg-rose-700' => $set->post_type->value === 'lost',
                         'bg-emerald-600 dark:bg-emerald-700' => $set->post_type->value !== 'lost',
                     ])>

                    <div class="flex items-center gap-4">
                        <span class="flex h-16 w-16 flex-none items-center justify-center rounded-2xl bg-white/15 ring-1 ring-inset ring-white/25">
                            <x-dashboard.icon :name="$item->iconName()" class="h-8 w-8 text-white" />
                        </span>

                        <span class="text-xs font-bold uppercase tracking-[0.18em] text-white/70">
                            {{ $loop->iteration }} de {{ $set->items->count() }}
                        </span>
                    </div>

                    <h3 class="text-3xl font-extrabold leading-[1.1] tracking-tight text-white antialiased sm:text-[2rem] [text-wrap:balance]">
                        {{ $item->title }}
                    </h3>

                    <p class="whitespace-pre-line text-lg font-medium leading-[1.65] text-white/90 antialiased">
                        {{ $item->body }}
                    </p>

                    {{-- The tick closes the deck: it rides on the last card --}}
                    @if($loop->last)
                        <label for="instructions_accepted"
                               class="flex cursor-pointer items-start gap-3 rounded-xl bg-white p-4 text-gray-900 shadow-sm transition-colors hover:bg-gray-50 dark:bg-gray-900 dark:text-white dark:hover:bg-gray-800">
                            <input type="checkbox"
                                   id="instructions_accepted"
                                   name="instructions_accepted"
                                   value="1"
                                   x-model="accepted"
                                   class="dui-checkbox dui-checkbox-primary dui-checkbox-sm mt-0.5 flex-none"
                                   @checked(old('instructions_accepted')) />
                            <span class="text-sm font-semibold leading-6">
                                {{ $set->acceptance_label }}
                            </span>
                        </label>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Where they are in the deck --}}
        <div class="flex items-center justify-center gap-2">
            @foreach($set->items as $item)
                <button type="button"
                        @click="cardIndex = {{ $loop->index }}"
                        aria-label="Indicación {{ $loop->iteration }}"
                        @class([
                            'h-2 rounded-full transition-all duration-200',
                            'bg-rose-600' => $set->post_type->value === 'lost',
                            'bg-emerald-600' => $set->post_type->value !== 'lost',
                        ])
                        :class="cardIndex === {{ $loop->index }} ? 'w-7 opacity-100' : 'w-2 opacity-25 hover:opacity-50'"></button>
            @endforeach
        </div>

        {{-- This step walks its own deck, so it carries its own navigation --}}
        <div class="mx-auto flex w-full max-w-lg items-center gap-3">
            <button type="button"
                    x-show="cardIndex > 0"
                    @click="prevCard()"
                    class="dui-btn dui-btn-ghost dui-btn-md h-14 min-h-14 px-3 text-base font-medium text-gray-500 dark:text-gray-400">
                ← <span class="hidden sm:inline">Anterior</span>
            </button>

            <button type="button"
                    x-show="! onLastCard"
                    @click="nextCard()"
                    class="dui-btn dui-btn-primary dui-btn-lg h-14 min-h-14 flex-1 text-base font-bold shadow-md sm:text-lg">
                Siguiente →
            </button>

            <button type="button"
                    x-show="onLastCard"
                    x-cloak
                    :disabled="! accepted"
                    @click="next()"
                    class="dui-btn dui-btn-primary dui-btn-lg h-14 min-h-14 flex-1 text-base font-bold shadow-md sm:text-lg">
                Continuar al formulario →
            </button>
        </div>
    </div>
</section>
