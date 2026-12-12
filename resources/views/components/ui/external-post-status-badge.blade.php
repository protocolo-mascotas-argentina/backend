@props(['status' => null])

@if ($status)
    <span {{ $attributes->merge(['class' => 'dui-badge dui-badge-sm shrink-0 whitespace-nowrap '.$status->badgeClass()]) }}>
        {{ $status->label() }}
    </span>
@else
    <span class="text-xs text-base-content/30">—</span>
@endif
