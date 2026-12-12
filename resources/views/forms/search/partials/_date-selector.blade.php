<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fecha</label>
    <div class="grid grid-cols-3 gap-2">
        <div>
            <label for="day" class="block text-xs text-gray-600 dark:text-gray-400 mb-1">Día</label>
            <input
                type="number"
                id="day"
                x-model="filters.day"
                min="1"
                max="31"
                placeholder="DD"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400"
            >
        </div>
        <div>
            <label for="month" class="block text-xs text-gray-600 dark:text-gray-400 mb-1">Mes</label>
            <input
                type="number"
                id="month"
                x-model="filters.month"
                min="1"
                max="12"
                placeholder="MM"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400"
            >
        </div>
        <div>
            <label for="year" class="block text-xs text-gray-600 dark:text-gray-400 mb-1">Año</label>
            <input
                type="number"
                id="year"
                x-model="filters.year"
                min="2020"
                max="2030"
                placeholder="AAAA"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400"
            >
        </div>
    </div>
</div>
