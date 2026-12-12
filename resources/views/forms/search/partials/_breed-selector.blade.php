<div class="mb-4">
    <label for="breed_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
        Raza
        <span x-show="!filters.breed_id || filters.breed_id === ''" class="text-gray-500 dark:text-gray-400 font-normal">(indistinto)</span>
        <span x-show="filters.breed_id && filters.breed_id !== ''" class="text-blue-600 dark:text-blue-400 font-normal">
            - Filtro activo
        </span>
    </label>
    <select
        id="breed_id"
        x-model="filters.breed_id"
        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors"
        :class="filters.breed_id && filters.breed_id !== '' ? 'border-blue-500 dark:border-blue-400 ring-2 ring-blue-200 dark:ring-blue-900' : ''"
    >
        <option value="">Indistinto (Todas las razas)</option>
        <!-- Options populated dynamically by updateBreedOptions() -->
    </select>
    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-show="!filters.breed_id || filters.breed_id === ''">
        No se filtrará por raza - se mostrarán todas
    </p>
</div>
