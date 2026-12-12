@props([
    'icon' => 'inbox',
    'title' => 'Nada por acá',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-2 py-10 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-base-200 text-base-content/40">
        <x-dashboard.icon :name="$icon" class="h-6 w-6" />
    </span>
    <p class="font-medium">{{ $title }}</p>
    @if ($description)
        <p class="max-w-sm text-sm text-base-content/60">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
