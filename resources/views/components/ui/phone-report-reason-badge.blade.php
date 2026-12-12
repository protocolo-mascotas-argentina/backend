@props(['reason' => null])

@if ($reason)
    <span {{ $attributes->merge(['class' => 'dui-badge dui-badge-sm shrink-0 whitespace-nowrap '.$reason->badgeClass()]) }}>
        {{ $reason->label() }}
    </span>
@else
    <span class="text-xs text-base-content/30">—</span>
@endif
