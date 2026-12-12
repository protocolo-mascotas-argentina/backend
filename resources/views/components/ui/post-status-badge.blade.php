@if ($postStatus)
    <span {{ $attributes->merge(['class' => 'dui-badge dui-badge-sm shrink-0 '.$postStatus->badgeClass()]) }}>
        {{ $postStatus->label() }}
    </span>
@endif
