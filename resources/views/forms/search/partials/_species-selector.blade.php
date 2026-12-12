<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Especie</label>
    <div class="grid grid-cols-3 gap-3">
        <label class="flex flex-col items-center p-4 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.species === '{{ \App\Utils\Enums\Species::DOG->value }}' ? 'border-amber-500 bg-amber-50 dark:bg-amber-900/30 dark:border-amber-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.species" value="{{ \App\Utils\Enums\Species::DOG->value }}" class="sr-only">
            <input type="hidden" x-model="filters.pet_species" :value="filters.species">
            <img class="w-12 h-12 mb-2" src="{{ asset('/storage/site/icons/perro.png') }}" alt="Perro">
            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Perro</span>
        </label>

        <label class="flex flex-col items-center p-4 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.species === '{{ \App\Utils\Enums\Species::CAT->value }}' ? 'border-yellow-500 bg-yellow-50 dark:bg-yellow-900/30 dark:border-yellow-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.species" value="{{ \App\Utils\Enums\Species::CAT->value }}" class="sr-only">
            <input type="hidden" x-model="filters.pet_species" :value="filters.species">
            <img class="w-12 h-12 mb-2" src="{{ asset('/storage/site/icons/gato.png') }}" alt="Gato">
            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Gato</span>
        </label>

        <label class="flex flex-col items-center p-4 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.species === '{{ \App\Utils\Enums\Species::ANY->value }}' ? 'border-gray-500 bg-gray-50 dark:bg-gray-700 dark:border-gray-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.species" value="{{ \App\Utils\Enums\Species::ANY->value }}" class="sr-only">
            <input type="hidden" x-model="filters.pet_species" :value="filters.species">
            <svg class="w-12 h-12 mb-2 text-gray-600 dark:text-gray-300" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 0a1 1 0 0 1 1 1v5.3l4.6-2.7a1 1 0 1 1 1 1.8L10 8l4.6 2.6a1 1 0 1 1-1 1.8L9 9.7V15a1 1 0 1 1-2 0V9.7l-4.6 2.7a1 1 0 1 1-1-1.8L6 8 1.4 5.4a1 1 0 0 1 1-1.8L7 6.3V1a1 1 0 0 1 1-1"/>
            </svg>
            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Ambos</span>
        </label>
    </div>
</div>
