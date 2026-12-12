@props(['visibility' => null])

@if ($visibility)
    <span {{ $attributes->merge(['class' => 'dui-badge dui-badge-sm shrink-0 whitespace-nowrap '.$visibility->badgeClass()]) }}>
        {{ $visibility->label() }}
    </span>
@else
    <span class="text-xs text-base-content/30">—</span>
@endif
