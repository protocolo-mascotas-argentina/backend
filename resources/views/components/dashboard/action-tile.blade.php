@props([
    'title' => '',
    'description' => null,
    'href' => '#',
    'icon' => 'home',
    'tone' => 'primary',
    'as' => 'a',
])

<{{ $as }} @if ($as === 'a') href="{{ $href }}" @else type="button" @endif
   {{ $attributes->merge(['class' => 'dui-card group flex flex-row items-center gap-4 border border-base-300 bg-base-100 p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md']) }}>
    <span @class([
        'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl transition-colors',
        'bg-primary/10 text-primary group-hover:bg-primary group-hover:text-primary-content' => $tone === 'primary',
        'bg-secondary/10 text-secondary group-hover:bg-secondary group-hover:text-secondary-content' => $tone === 'secondary',
        'bg-success/10 text-success group-hover:bg-success group-hover:text-success-content' => $tone === 'success',
        'bg-info/10 text-info group-hover:bg-info group-hover:text-info-content' => $tone === 'info',
        'bg-warning/10 text-warning group-hover:bg-warning group-hover:text-warning-content' => $tone === 'warning',
        'bg-error/10 text-error group-hover:bg-error group-hover:text-error-content' => $tone === 'error',
    ])>
        <x-dashboard.icon :name="$icon" class="h-6 w-6" />
    </span>

    <span class="min-w-0">
        <span class="block font-semibold leading-tight">{{ $title }}</span>
        @if ($description)
            <span class="mt-0.5 block text-sm text-base-content/60">{{ $description }}</span>
        @endif
    </span>
</{{ $as }}>
