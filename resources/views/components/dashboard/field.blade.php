@props([
    'label' => null,
    'name' => null,
    'required' => false,
    'hint' => null,
])

{{--
    Wrapper shared by every dashboard form control: the label with its required
    marker, the control itself, an optional hint, and the validation message for
    the field, so no screen has to lay those out by hand.
--}}
<label {{ $attributes->merge(['class' => 'dui-form-control w-full']) }}>
    @if ($label)
        <span class="dui-label-text mb-1 block text-sm font-medium">
            {{ $label }}
            @if ($required)
                <span class="text-error">*</span>
            @endif
        </span>
    @endif

    {{ $slot }}

    @if ($hint)
        <span class="mt-1 block text-xs text-base-content/60">{{ $hint }}</span>
    @endif

    @if ($name && $errors->has($name))
        <span class="mt-1 block text-xs font-medium text-error">{{ $errors->first($name) }}</span>
    @endif
</label>
