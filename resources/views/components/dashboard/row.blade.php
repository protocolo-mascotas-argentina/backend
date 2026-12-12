@props([
    'title' => '',
    'meta' => null,
    'badge' => null,
    'badgeTone' => 'neutral',
    'href' => null,
    'icon' => 'paw',
    'thumb' => null,
])

<div class="flex items-center gap-3 rounded-lg px-2 py-2.5 transition-colors hover:bg-base-200">
    @if ($thumb)
        <img src="{{ $thumb }}" alt="" loading="lazy" class="h-9 w-9 shrink-0 rounded-lg object-cover" />
    @else
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-base-200 text-base-content/60">
            <x-dashboard.icon :name="$icon" class="h-4 w-4" />
        </span>
    @endif

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium">
            @if ($href)
                <a href="{{ $href }}" class="hover:text-primary hover:underline">{{ $title }}</a>
            @else
                {{ $title }}
            @endif
        </p>
        @if ($meta)
            <p class="truncate text-xs text-base-content/50">{{ $meta }}</p>
        @endif
    </div>

    @if ($badge)
        <span @class([
            'dui-badge dui-badge-sm shrink-0',
            'dui-badge-primary' => $badgeTone === 'primary',
            'dui-badge-success' => $badgeTone === 'success',
            'dui-badge-info' => $badgeTone === 'info',
            'dui-badge-warning' => $badgeTone === 'warning',
            'dui-badge-error' => $badgeTone === 'error',
            'dui-badge-ghost' => $badgeTone === 'neutral',
        ])>{{ $badge }}</span>
    @endif

    {{ $slot }}
</div>
