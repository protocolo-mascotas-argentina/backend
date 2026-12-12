{{--
    Step indicator for the pet form wizard. Reads its state from the
    petFormWizard Alpine component that wraps the form.
--}}
<div class="px-4 py-4 sm:px-8">
    {{-- Compact bar: always readable, the only thing shown on phones --}}
    <div class="flex items-center justify-between text-xs font-semibold text-gray-500 dark:text-gray-400">
        <span x-text="'Paso ' + (index + 1) + ' de ' + total"></span>
        <span class="text-indigo-600 dark:text-indigo-400" x-text="steps[index].label"></span>
    </div>
    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700 sm:hidden">
        <div class="h-full rounded-full bg-indigo-600 transition-all duration-300 ease-out dark:bg-indigo-400"
             :style="'width:' + progress + '%'"></div>
    </div>

    {{-- Full step list from sm up --}}
    <ul class="dui-steps mt-4 hidden w-full sm:flex">
        <template x-for="(step, i) in steps" :key="step.id">
            <li class="dui-step text-xs"
                :class="i <= maxVisited ? 'dui-step-primary' : ''"
                :data-content="i < index ? '✓' : (i + 1)">
                <button type="button"
                        @click="go(step.id)"
                        :disabled="i > maxVisited"
                        class="px-1 py-0.5 text-xs transition-colors disabled:cursor-default"
                        {{-- Three states told apart by hue, not by fading out: a step
                             you can jump back to reads as a link, one you have not
                             reached yet reads as plain text. Both stay legible. --}}
                        :class="i === index
                            ? 'font-bold text-gray-900 dark:text-white'
                            : (i <= maxVisited ? 'text-indigo-600 hover:text-indigo-800 dark:text-indigo-300 dark:hover:text-indigo-200' : 'text-gray-500 dark:text-gray-400')"
                        x-text="step.label"></button>
            </li>
        </template>
    </ul>
</div>
