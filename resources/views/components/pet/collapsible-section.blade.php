@props([
    'title',
    'icon' => null,
    'defaultOpen' => false,
    'id' => null,
    'count' => null
])

<div x-data="{ open: @js($defaultOpen) }" class="bg-white dark:bg-gray-800 shadow-lg rounded-lg overflow-hidden" @if($id) id="{{ $id }}" @endif>
    {{-- Header --}}
    <button @click="open = !open"
            type="button"
            class="w-full px-6 py-4 flex items-center justify-between bg-gray-50 dark:bg-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 focus:bg-gray-100 dark:focus:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500 transition-colors border-b border-gray-200 dark:border-gray-700"
            :aria-expanded="open.toString()"
            aria-label="Expandir o contraer sección de {{ strtolower($title) }}">

        <div class="flex items-center space-x-3">
            @if($icon)
            <svg class="w-6 h-6 text-gray-600 dark:text-gray-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                {!! $icon !!}
            </svg>
            @endif
            <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100">{{ $title }}</h2>
            @if($count !== null && $count > 0)
            <span class="inline-flex items-center rounded-full bg-indigo-100 dark:bg-gray-700 px-2.5 py-0.5 text-xs font-medium text-indigo-700 dark:text-indigo-300 comment-count-badge">
                {{ $count }}
            </span>
            @endif
        </div>

        {{-- Chevron Icon --}}
        <svg class="w-6 h-6 text-gray-600 dark:text-gray-300 transition-transform duration-200"
             :class="{'rotate-180': open}"
             xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    {{-- Content --}}
    <div x-show="open"
         x-collapse
         class="p-6">
        {{ $slot }}
    </div>
</div>
