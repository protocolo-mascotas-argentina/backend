<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo de búsqueda</label>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="relative flex flex-col p-3 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.condition === 'lost' ? 'border-red-500 bg-red-50 dark:bg-red-900/30 dark:border-red-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.condition" value="lost" class="sr-only">
            <div class="flex items-center w-full mb-1">
                <svg class="w-6 h-6 mr-2 text-red-600 dark:text-red-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M10.05 4.575a1.575 1.575 0 1 0-3.15 0v3m3.15-3v-1.5a1.575 1.575 0 0 1 3.15 0v1.5m-3.15 0 .075 5.925m3.075.75V4.575m0 0a1.575 1.575 0 0 1 3.15 0V15M6.9 7.575a1.575 1.575 0 1 0-3.15 0v8.175a6.75 6.75 0 0 0 6.75 6.75h2.018a5.25 5.25 0 0 0 3.712-1.538l1.732-1.732a5.25 5.25 0 0 0 1.538-3.712l.003-2.024a.668.668 0 0 1 .198-.471 1.575 1.575 0 1 0-2.228-2.228 3.818 3.818 0 0 0-1.12 2.687M6.9 7.575V12m6.27 4.318A4.49 4.49 0 0 1 16.35 15m.002 0h-.002" />
                </svg>
                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Perdidas (Buscadas)</span>
            </div>
            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">Encontraste una mascota en la calle que estás reteniendo y estás buscando a su familia</p>
        </label>

        <label class="relative flex flex-col p-3 border-2 rounded-lg cursor-pointer transition bg-white dark:bg-gray-800"
               :class="filters.condition === 'found' ? 'border-green-500 bg-green-50 dark:bg-green-900/30 dark:border-green-400' : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'">
            <input type="radio" x-model="filters.condition" value="found" class="sr-only">
            <div class="flex items-center w-full mb-1">
                <svg class="w-6 h-6 mr-2 text-green-600 dark:text-green-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16.712 4.33a9.027 9.027 0 0 1 1.652 1.306c.51.51.944 1.064 1.306 1.652M16.712 4.33l-3.448 4.138m3.448-4.138a9.014 9.014 0 0 0-9.424 0M19.67 7.288l-4.138 3.448m4.138-3.448a9.014 9.014 0 0 1 0 9.424m-4.138-5.976a3.736 3.736 0 0 0-.88-1.388 3.737 3.737 0 0 0-1.388-.88m2.268 2.268a3.765 3.765 0 0 1 0 2.528m-2.268-4.796a3.765 3.765 0 0 0-2.528 0m4.796 4.796c-.181.506-.475.982-.88 1.388a3.736 3.736 0 0 1-1.388.88m2.268-2.268 4.138 3.448m0 0a9.027 9.027 0 0 1-1.306 1.652c-.51.51-1.064.944-1.652 1.306m0 0-3.448-4.138m3.448 4.138a9.014 9.014 0 0 1-9.424 0m5.976-4.138a3.765 3.765 0 0 1-2.528 0m0 0a3.736 3.736 0 0 1-1.388-.88 3.737 3.737 0 0 1-.88-1.388m2.268 2.268L7.288 19.67m0 0a9.024 9.024 0 0 1-1.652-1.306 9.027 9.027 0 0 1-1.306-1.652m0 0 4.138-3.448M4.33 16.712a9.014 9.014 0 0 1 0-9.424m4.138 5.976a3.765 3.765 0 0 1 0-2.528m0 0c.181-.506.475-.982.88-1.388a3.736 3.736 0 0 1 1.388-.88m-2.268 2.268L4.33 7.288m6.406 1.18L7.288 4.33m0 0a9.024 9.024 0 0 0-1.652 1.306A9.025 9.025 0 0 0 4.33 7.288" />
                </svg>
                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Encontradas (En Tránsito)</span>
            </div>
            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">Se perdió tu mascota y estás buscando a quien pudo haberla encontrado y la tenga en tránsito.</p>
        </label>
    </div>
</div>
