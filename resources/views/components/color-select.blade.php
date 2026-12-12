@props([
    'target',
    'colors',
    'colorLabels' => [],
    'default' => null,
    'nullable' => true,
    'label' => 'Color'
])

<x-select id="{{ $target }}" label="{{ $label }}" name="{{ $target }}" {{ $attributes }}>
    @if($nullable)
        <option value="" @selected(old($target, $default) === '')></option>
    @endif
    @foreach($colors as $color)
        <option value="{{ $color }}" @selected(old($target, $default) === $color)>
            {{ $colorLabels[$color] ?? ucfirst($color) }}
        </option>
    @endforeach
</x-select>
