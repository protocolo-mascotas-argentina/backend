@props(['colors'])

<div class="flex flex-wrap items-center gap-1.5">
    @forelse ($colors as $color)
        <span class="h-7 w-7 rounded-full shadow-sm ring-1 ring-inset ring-base-content/20"
              style="background-color: {{ $color }}" title="{{ $color }}"></span>
    @empty
        <span class="text-sm text-base-content/50">Sin dato</span>
    @endforelse
</div>
