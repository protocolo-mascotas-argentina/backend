<div class="mb-6">
    <label for="{{ $attributes['id'] }}" class="block text-sm font-semibold leading-6 text-gray-900 dark:text-gray-100 mb-2">
        {{ $attributes['label'] }}
        {{-- Truthiness, not presence: `:required="false"` must not draw the asterisk --}}
        @if($attributes->get('required'))
            <span class="text-red-600 dark:text-red-400 text-lg font-bold ml-1">*</span>
        @endif
    </label>
    <div>
        <select id="{{ $attributes['id'] }}" name="{{ $attributes['name'] }}" autocomplete="{{ $attributes['name'] }}"
                class="block w-full px-4 py-3.5 text-base
                       bg-white dark:bg-gray-700
                       border-2 border-gray-300 dark:border-gray-600
                       rounded-lg
                       text-gray-900 dark:text-white
                       focus:border-indigo-500 dark:focus:border-indigo-400
                       focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900
                       focus:outline-none
                       transition-all duration-200
                       {{ $errors->has($attributes['name']) ? 'border-red-500 dark:border-red-400' : '' }}"
                {{ $attributes->get('required') ? 'required' : '' }}>
            {{ $slot }}
        </select>

        @if ($errors->has($attributes['name']))
            <p class="text-red-600 dark:text-red-400 text-sm mt-2 font-medium">
                {{ $errors->first($attributes['name']) }}
            </p>
        @endif
    </div>
</div>
