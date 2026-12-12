@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-gray-700 dark:text-white dark:bg-gray-300']) }}>
    {{ $value ?? $slot }}
</label>
