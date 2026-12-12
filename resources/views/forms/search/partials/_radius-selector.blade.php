<div class="mb-4">
    <label for="radius" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Alcance Geográfico</label>
    <select
        id="radius"
        x-model="filters.radius"
        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400"
    >
        <option value="5">Barrial (5 km)</option>
        <option value="12">Ciudad (12 km)</option>
        <option value="35">Gran Ciudad (35 km)</option>
        <option value="120">Amplio (120 km)</option>
        <option value="500">Regional (500 km)</option>
        <option value="1600">Extendido (+500 km)</option>
        <option value="">Indistinto</option>
    </select>
</div>
