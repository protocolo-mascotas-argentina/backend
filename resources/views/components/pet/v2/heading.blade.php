@props([
    'title',
    'subtitle' => null,
    'icon' => null,
    'trailing' => null,
])

<div class="flex items-start justify-between gap-3">
    <div class="min-w-0">
        <div class="flex items-center gap-2">
            @if($icon)
                {{ $icon }}
            @endif
            <h2 class="text-base font-bold text-base-content">{{ $title }}</h2>
        </div>
        @if($subtitle)
            <p class="mt-1 text-sm text-base-content/60">{{ $subtitle }}</p>
        @endif
    </div>
    @if($trailing)
        <div class="shrink-0">{{ $trailing }}</div>
    @endif
</div>
