<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Género</label>
    <div class="grid grid-cols-3 gap-3">
        <label class="flex flex-col items-center p-3 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.gender === 'M' ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30 dark:border-blue-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.gender" value="M" class="sr-only">
            <input type="hidden" x-model="filters.pet_gender" :value="filters.gender">
            <svg class="w-8 h-8 mb-1 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/>
            </svg>
            <span class="text-xs font-semibold text-gray-900 dark:text-gray-100">Macho</span>
        </label>

        <label class="flex flex-col items-center p-3 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.gender === 'F' ? 'border-pink-500 bg-pink-50 dark:bg-pink-900/30 dark:border-pink-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.gender" value="F" class="sr-only">
            <input type="hidden" x-model="filters.pet_gender" :value="filters.gender">
            <svg class="w-8 h-8 mb-1 text-pink-600 dark:text-pink-400" fill="currentColor" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/>
            </svg>
            <span class="text-xs font-semibold text-gray-900 dark:text-gray-100">Hembra</span>
        </label>

        <label class="flex flex-col items-center p-3 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.gender === 'U' ? 'border-gray-500 bg-gray-50 dark:bg-gray-700 dark:border-gray-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.gender" value="U" class="sr-only">
            <input type="hidden" x-model="filters.pet_gender" :value="filters.gender">
            <svg class="w-8 h-8 mb-1 text-gray-600 dark:text-gray-300" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm0-1A7 7 0 1 1 8 1a7 7 0 0 1 0 14z"/>
            </svg>
            <span class="text-xs font-semibold text-gray-900 dark:text-gray-100">Indistinto</span>
        </label>
    </div>
</div>
