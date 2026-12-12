@if ($formType)
    <span {{ $attributes->class([
        'dui-badge dui-badge-sm shrink-0 whitespace-nowrap',
        'dui-badge-error' => $formType->tone() === 'error',
        'dui-badge-success' => $formType->tone() === 'success',
        'dui-badge-info' => $formType->tone() === 'info',
        'dui-badge-secondary' => $formType->tone() === 'secondary',
        'dui-badge-accent' => $formType->tone() === 'accent',
    ]) }}>
        {{ $formType->label() }}
    </span>
@else
    <span class="text-xs text-base-content/30">—</span>
@endif
