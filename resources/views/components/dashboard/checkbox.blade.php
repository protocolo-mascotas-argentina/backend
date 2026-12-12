@props([
    'name',
    'label' => null,
    'checked' => false,
    'value' => 1,
    'hint' => null,
    'submitFalse' => false,
])

<label {{ $attributes->merge(['class' => 'flex items-start gap-3']) }}>
    {{-- An unchecked box sends nothing, so forms that toggle a stored flag need
         a companion field to carry the "off" state. --}}
    @if ($submitFalse)
        <input type="hidden" name="{{ $name }}" value="0">
    @endif

    <input type="checkbox"
           name="{{ $name }}"
           value="{{ $value }}"
           @checked(old($name, $checked))
           class="dui-checkbox dui-checkbox-sm mt-0.5">

    <span class="text-sm">
        <span class="font-medium">{{ $label }}</span>

        @if ($hint)
            <span class="block text-base-content/60">{{ $hint }}</span>
        @endif

        @if ($errors->has($name))
            <span class="block text-xs font-medium text-error">{{ $errors->first($name) }}</span>
        @endif
    </span>
</label>
