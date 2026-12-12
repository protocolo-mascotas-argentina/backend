@props([
    'name',
    'label' => null,
    'value' => null,
    'type' => 'text',
    'required' => false,
    'hint' => null,
])

<x-dashboard.field :label="$label" :name="$name" :required="$required" :hint="$hint">
    <input type="{{ $type }}"
           name="{{ $name }}"
           value="{{ old($name, $value) }}"
           @required($required)
           {{ $attributes->class([
               'dui-input dui-input-bordered dui-input-sm w-full',
               'dui-input-error' => $errors->has($name),
           ]) }}>
</x-dashboard.field>
