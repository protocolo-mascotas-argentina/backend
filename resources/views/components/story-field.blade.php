@props([
    'title',
    'label',
    'placeholder',
    'prompts' => [],
    'hint' => null,
    'name' => 'storytelling',
    'id' => 'storytelling',
])

{{--
    The mandatory "contanos qué pasó" block. Deliberately not an
    x-form-collapse: search groups work from this text, so it must be the
    opposite of hidden. The guiding questions and the live counter are there to
    make a blank box answerable instead of intimidating.
--}}
<div {{ $attributes->merge(['class' => 'mb-6 mt-6 rounded-xl border-2 border-indigo-200 bg-indigo-50/60 p-4 dark:border-indigo-900 dark:bg-indigo-950/30 sm:p-5']) }}>
    <h3 class="text-base font-bold text-gray-900 dark:text-white">
        {{ $title }}
        <span class="ml-1 text-lg font-bold text-red-600 dark:text-red-400">*</span>
    </h3>

    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
        Es lo que leen los grupos de búsqueda para saber por dónde empezar.
    </p>

    @if(count($prompts))
        <div class="mt-4 rounded-lg bg-white/70 p-3 dark:bg-gray-800/60">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700 dark:text-indigo-300">
                Ayudanos con estas preguntas
            </p>
            <ul class="mt-2 space-y-1 text-sm text-gray-700 dark:text-gray-200">
                @foreach($prompts as $prompt)
                    <li class="flex gap-2">
                        <span aria-hidden="true" class="text-indigo-500 dark:text-indigo-400">•</span>
                        <span>{{ $prompt }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-4" x-data="storyCounter({{ (int) config('biz.form_story.min') }})">
        <label for="{{ $id }}" class="mb-2 block text-sm font-semibold leading-6 text-gray-900 dark:text-gray-100">
            {{ $label }}
        </label>

        <textarea id="{{ $id }}"
                  name="{{ $name }}"
                  rows="6"
                  required
                  x-model="value"
                  placeholder="{{ $placeholder }}"
                  class="w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3.5 text-base text-gray-900 placeholder-gray-400 transition-all duration-200 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900 {{ $errors->has($name) ? 'border-red-500 dark:border-red-400' : '' }}">{{ old($name) }}</textarea>

        <p class="mt-2 text-right text-xs"
           :class="enough ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400'">
            <span x-text="length"></span>/{{ (int) config('biz.form_story.min') }} caracteres
        </p>

        @error($name)
            <p class="mt-2 text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
        🔒 {{ $hint ?? 'Privado: sólo lo ve el equipo y los grupos de búsqueda.' }}
    </p>
</div>

@pushonce('scripts')
<script @cspNonce>
function registerStoryCounter() {
    window.Alpine.data('storyCounter', (min) => ({
        value: '',
        init() {
            this.value = this.$el.querySelector('textarea').value;
        },
        get length() { return this.value.trim().length; },
        get enough() { return this.length >= min; },
    }));
}

/* Same boot race as the wizard: Alpine may already be running by now. */
if (window.Alpine && window.Alpine.version) {
    registerStoryCounter();
} else {
    document.addEventListener('alpine:init', registerStoryCounter);
}
</script>
@endpushonce
