<div class="mb-4">
    <label for="age_range" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Edad</label>
    <select
        id="age_range"
        x-model="filters.age_range"
        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400"
    >
        <option value="">Indistinto</option>
        <option value="{{ \App\Utils\Enums\AgeRange::OFFSPRING->value }}">Cachorro/Cría</option>
        <option value="{{ \App\Utils\Enums\AgeRange::ADULT->value }}">Adulto</option>
        <option value="{{ \App\Utils\Enums\AgeRange::SENIOR->value }}">Anciano</option>
    </select>
</div>
