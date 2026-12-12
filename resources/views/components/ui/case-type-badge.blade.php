@props(['caseType' => null])

@if ($caseType)
    <span {{ $attributes->merge(['class' => 'dui-badge dui-badge-sm shrink-0 whitespace-nowrap '.$caseType->badgeClass()]) }}>
        {{ $caseType->label() }}
    </span>
@else
    <span class="text-xs text-base-content/30">—</span>
@endif
