@props([
    'name',
    'label' => null,
    'selected' => null,
    'options' => [],
    'placeholder' => null,
    'required' => false,
    'hint' => null,
])

{{--
    Pass `options` as value => label to render them, or fill the slot when the
    options need markup of their own.
--}}
<x-dashboard.field :label="$label" :name="$name" :required="$required" :hint="$hint">
    <select name="{{ $name }}"
            @required($required)
            {{ $attributes->class([
                'dui-select dui-select-bordered dui-select-sm w-full bg-base-100',
                'dui-select-error' => $errors->has($name),
            ]) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @forelse ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $selected) === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @empty
            {{ $slot }}
        @endforelse
    </select>
</x-dashboard.field>
