@props([
    'title' => null,
    'subtitle' => null,
    'action' => null,
])

<section {{ $attributes->merge(['class' => 'dui-card border border-base-300 bg-base-100 shadow-sm']) }}>
    @if ($title)
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-base-300 px-4 py-3 sm:px-5">
            <div class="min-w-0">
                <h2 class="text-base font-semibold leading-tight">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="mt-0.5 text-sm text-base-content/60">{{ $subtitle }}</p>
                @endif
            </div>

            @if ($action)
                <div class="shrink-0">{{ $action }}</div>
            @endif
        </header>
    @endif

    <div class="p-4 sm:p-5">
        {{ $slot }}
    </div>
</section>
