@props(['name', 'label', 'options', 'selected' => null, 'model' => null])

{{--
    A question answered with one tap: a row of pill-shaped radio buttons.
    `options` maps each value to its label; `model` optionally names an Alpine
    property kept in sync, so another question can show or hide on the answer.
--}}
<fieldset data-field="{{ $name }}" class="flex flex-col gap-2">
    <legend class="mb-2 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $label }}</legend>
    <div class="flex flex-wrap gap-2">
        @foreach($options as $value => $optionLabel)
            <label class="cursor-pointer">
                <input type="radio"
                       name="{{ $name }}"
                       value="{{ $value }}"
                       class="peer sr-only"
                       @if($model) x-model="{{ $model }}" @endif
                       @checked((string) old($name, $selected) === (string) $value) />
                <span class="inline-flex min-w-[5.5rem] items-center justify-center rounded-full border-2 border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition
                             peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-checked:text-white
                             peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-200
                             dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:peer-checked:border-indigo-500 dark:peer-checked:bg-indigo-500 dark:peer-focus-visible:ring-indigo-900">
                    {{ $optionLabel }}
                </span>
            </label>
        @endforeach
    </div>
    @error($name)
        <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</fieldset>
