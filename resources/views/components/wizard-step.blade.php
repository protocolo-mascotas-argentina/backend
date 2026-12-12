@props([
    'id',
    'title',
    'subtitle' => null,
    'icon' => null,
])

<section
    data-step="{{ $id }}"
    x-show="current === '{{ $id }}'"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    class="space-y-6"
>
    <header class="flex items-start gap-3">
        @if($icon)
            <span class="flex-shrink-0 text-indigo-600 dark:text-indigo-400 mt-0.5">{!! $icon !!}</span>
        @endif
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $title }}</h2>
            @if($subtitle)
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
            @endif
        </div>
    </header>

    <div>
        {{ $slot }}
    </div>
</section>
