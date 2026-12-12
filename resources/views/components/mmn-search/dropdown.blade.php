@props(['formId' => 'mmn-search-form', 'inputId' => 'mmn-case-number', 'errorId' => 'mmn-error-message'])

<!-- MMN Quick Search Dropdown -->
<div class="relative" x-data="{ open: false }">
    <button @click="open = !open"
            class="inline-flex items-center gap-2 px-3 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium rounded-lg shadow-sm hover:shadow-md transition-all duration-200">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <span class="hidden lg:inline">MMN</span>
    </button>

    <!-- Dropdown Panel -->
    <div x-show="open"
         @click.outside="open = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-200 dark:border-gray-700 z-50"
         style="display: none;">
        <div class="p-4">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Buscar por Número de Caso</h3>
            <form id="{{ $formId }}" class="space-y-3" data-pet-route="{{ route('pet.profile', ['pet' => 'PET_ID']) }}">
                <div class="flex gap-2">
                    <div class="relative flex items-stretch flex-grow">
                        <span class="inline-flex items-center px-2.5 rounded-l-md border border-r-0 border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-400 text-sm font-bold transition-colors duration-300">
                            MMN
                        </span>
                        <input id="{{ $inputId }}" name="pet" type="number" min="1" max="9999" maxlength="4" required
                               inputmode="numeric" pattern="[0-9]*"
                               data-digits="4"
                               class="block w-full rounded-none rounded-r-md border border-gray-300 dark:border-gray-600 px-2.5 py-1.5 text-gray-900 dark:text-white bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-500 focus:border-orange-500 dark:focus:border-orange-400 focus:ring-orange-500 dark:focus:ring-orange-400 text-base monospace transition-colors duration-300"
                               placeholder="Ej: 1234">
                    </div>
                    <button type="submit"
                            class="flex-none px-3 py-1.5 bg-gradient-to-r from-orange-500 to-orange-600 dark:from-orange-600 dark:to-orange-700 text-white text-sm font-semibold rounded-md shadow-sm hover:shadow-md hover:scale-105 transition-all duration-200">
                        Ir
                    </button>
                </div>
                <p id="{{ $errorId }}" class="text-xs text-red-600 dark:text-red-400" style="display: none;">Error al buscar.</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Ingresa el número de caso (MMN) para ir directo a la ficha.</p>
            </form>
        </div>
    </div>
</div>
