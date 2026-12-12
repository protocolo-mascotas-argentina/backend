@props([
    'label' => '',
    'value' => '',
    'hint' => null,
    'icon' => 'home',
    'tone' => 'primary',
])

<div class="dui-card border border-base-300 bg-base-100 shadow-sm transition-shadow hover:shadow-md">
    <div class="flex items-start gap-4 p-4 sm:p-5">
        <span @class([
            'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl',
            'bg-primary/10 text-primary' => $tone === 'primary',
            'bg-secondary/10 text-secondary' => $tone === 'secondary',
            'bg-success/10 text-success' => $tone === 'success',
            'bg-info/10 text-info' => $tone === 'info',
            'bg-warning/10 text-warning' => $tone === 'warning',
            'bg-error/10 text-error' => $tone === 'error',
        ])>
            <x-dashboard.icon :name="$icon" class="h-5 w-5" />
        </span>

        <div class="min-w-0">
            <p class="text-2xl font-bold leading-tight tracking-tight">{{ $value }}</p>
            <p class="text-sm font-medium text-base-content/80">{{ $label }}</p>
            @if ($hint)
                <p class="mt-0.5 truncate text-xs text-base-content/50">{{ $hint }}</p>
            @endif
        </div>
    </div>
</div>
