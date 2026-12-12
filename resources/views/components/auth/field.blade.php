@props(['name', 'label', 'type' => 'text', 'value' => null])

{{-- Label, input and its validation errors, so every auth form reads the same. --}}
<div {{ $attributes->only('class')->merge(['class' => 'space-y-1.5']) }}>
    <div class="flex items-baseline justify-between gap-2">
        <label for="{{ $attributes->get('id', $name) }}" class="text-sm font-medium text-base-content">{{ $label }}</label>
        {{ $aside ?? '' }}
    </div>

    <input id="{{ $attributes->get('id', $name) }}"
           name="{{ $name }}"
           type="{{ $type }}"
           @if ($type !== 'password') value="{{ $value }}" @endif
           @if ($errors->has($name)) aria-invalid="true" @endif
           {{ $attributes->except(['class', 'id'])->class([
               'dui-input dui-input-bordered w-full bg-base-100 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30',
               'dui-input-error' => $errors->has($name),
           ]) }}>

    {{ $hint ?? '' }}

    <x-input-error :messages="$errors->get($name)" />
</div>
