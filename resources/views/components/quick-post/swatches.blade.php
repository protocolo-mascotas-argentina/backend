@props(['name', 'label', 'colors', 'selected' => null])

{{--
    A colour answered with one tap: a grid of swatch radios with the palette's
    names under each. `selected` pre-selects a value (an AI guess, say).
--}}
<fieldset data-field="{{ $name }}" class="flex flex-col gap-2">
    <legend class="mb-2 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $label }}</legend>
    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
        @foreach($colors as $color)
            <label class="cursor-pointer">
                <input type="radio" name="{{ $name }}" value="{{ $color }}" class="peer sr-only"
                       @checked(strtoupper((string) old($name, $selected)) === $color) />
                <span class="flex items-center gap-2 rounded-lg border-2 border-gray-200 bg-white p-2 text-xs font-medium text-gray-800 transition peer-checked:border-indigo-600 peer-checked:ring-2 peer-checked:ring-indigo-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:peer-checked:border-indigo-400 dark:peer-checked:ring-indigo-900">
                    <span class="h-6 w-6 shrink-0 rounded-full border border-gray-300 dark:border-gray-500" style="background-color: {{ $color }}"></span>
                    {{ config('biz.color_labels.'.$color) ?? $color }}
                </span>
            </label>
        @endforeach
    </div>
    @error($name)
        <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</fieldset>
