@props([
    'name',
    'label' => null,
    'value' => null,
    'rows' => 4,
    'required' => false,
    'hint' => null,
])

<x-dashboard.field :label="$label" :name="$name" :required="$required" :hint="$hint">
    <textarea name="{{ $name }}"
              rows="{{ $rows }}"
              @required($required)
              {{ $attributes->class([
                  'dui-textarea dui-textarea-bordered w-full',
                  'dui-textarea-error' => $errors->has($name),
              ]) }}>{{ old($name, $value) }}</textarea>
</x-dashboard.field>
