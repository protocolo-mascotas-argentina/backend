@props([
    'title' => '¿Cómo funciona? Leé antes de empezar',
])

{{-- Expandable instructions box — collapsed by default, readable font. Body goes in the slot. --}}
<div
    x-data="{ open: false }"
    {{ $attributes->merge(['class' => 'bg-white dark:bg-gray-800 rounded-2xl shadow-sm ring-1 ring-gray-200/70 dark:ring-gray-700/70 overflow-hidden']) }}
>
    <button
        type="button"
        @click="open = !open"
        :aria-expanded="open"
        class="w-full flex items-center justify-between gap-3 px-5 py-4 text-left"
    >
        <span class="flex items-center gap-2.5 min-w-0">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5 flex-shrink-0 text-orange-500">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                {{ $title }}
            </span>
        </span>
        <svg :class="open ? 'rotate-180' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4 flex-shrink-0 text-gray-500 transition-transform">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </button>
    <div x-show="open" x-cloak x-collapse>
        <section class="mx-auto max-w-3xl rounded-2xl bg-white p-6 shadow-sm">
            {{ $slot }}
        </section>
    </div>
</div>
