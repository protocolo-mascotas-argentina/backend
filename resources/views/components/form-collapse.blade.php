@props([
    'title',
    'hint' => null,
    'open' => false,
    'badge' => 'Opcional',
])

{{--
    Disclosure for optional form blocks.

    Deliberately not daisyUI's `collapse`: its hidden checkbox is stretched to
    100% of the component with z-index 1, so it sits on top of the expanded
    content and swallows clicks meant for the fields inside.
--}}
<div x-data="{ open: {{ $open ? 'true' : 'false' }} }"
     {{ $attributes->merge(['class' => 'mb-3 overflow-hidden border-t border-gray-100 dark:border-gray-700 sm:mb-4 sm:rounded-xl sm:border']) }}>
    <button type="button"
            @click="open = ! open"
            :aria-expanded="open"
            class="flex w-full items-center gap-2 py-3 text-left text-sm font-semibold text-gray-700 transition-colors hover:text-indigo-600 dark:text-gray-200 dark:hover:text-indigo-400 sm:px-4 sm:hover:bg-gray-50 sm:dark:hover:bg-gray-700/50">
        <span>{{ $title }}</span>
        @if($badge)
            <span class="dui-badge dui-badge-ghost dui-badge-sm font-normal">{{ $badge }}</span>
        @endif
        <span class="flex-1"></span>
        <svg class="h-4 w-4 flex-shrink-0 text-gray-400 transition-transform duration-200"
             :class="open ? 'rotate-180' : ''"
             fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="pb-4 sm:border-t sm:border-gray-100 sm:px-4 sm:py-4 sm:dark:border-gray-700">
        @if($hint)
            <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
