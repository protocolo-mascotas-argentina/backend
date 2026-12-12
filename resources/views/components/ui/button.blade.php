{{-- Safelist daisyUI button variants --}}
{{-- dui-btn-primary dui-btn-secondary dui-btn-accent dui-btn-neutral dui-btn-ghost dui-btn-link --}}
{{-- dui-btn-info dui-btn-success dui-btn-warning dui-btn-error dui-btn-outline --}}
{{-- dui-btn-xs dui-btn-sm dui-btn-md dui-btn-lg dui-btn-wide dui-btn-block dui-btn-circle --}}

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes()]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes()]) }}>{{ $slot }}</button>
@endif
