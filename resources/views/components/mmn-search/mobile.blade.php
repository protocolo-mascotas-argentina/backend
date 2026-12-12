@props(['formId' => 'mmn-mobile-search-form', 'inputId' => 'mmn-mobile-case-number', 'errorId' => 'mmn-mobile-error-message', 'compact' => false])

<!-- MMN Quick Search Mobile Card -->
<div @class([
    'bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700' => ! $compact,
])>
    @if ($compact)
        <label for="{{ $inputId }}" class="sr-only">Buscar por MMN</label>
    @else
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Buscar por MMN</h3>
    @endif
    <form id="{{ $formId }}" class="space-y-2" data-pet-route="{{ route('pet.profile', ['pet' => 'PET_ID']) }}">
        <div class="flex gap-2">
            <div class="relative flex items-stretch flex-grow">
                <span class="inline-flex items-center px-2.5 rounded-l-md border border-r-0 border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-400 text-sm font-bold transition-colors duration-300">
                    MMN
                </span>
                <input id="{{ $inputId }}" name="pet" type="number" min="1" max="9999" maxlength="4" required
                       inputmode="numeric" pattern="[0-9]*"
                       data-digits="4"
                       class="block w-full rounded-none rounded-r-md border border-gray-300 dark:border-gray-600 px-2.5 py-2 text-gray-900 dark:text-white bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-500 focus:border-orange-500 dark:focus:border-orange-400 focus:ring-orange-500 dark:focus:ring-orange-400 text-base monospace transition-colors duration-300"
                       placeholder="Nro de caso">
            </div>
            <button type="submit"
                    class="flex-none px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 dark:from-orange-600 dark:to-orange-700 text-white text-sm font-semibold rounded-md shadow-sm hover:shadow-md transition-all duration-200">
                Ir
            </button>
        </div>
        <p id="{{ $errorId }}" class="text-xs text-red-600 dark:text-red-400" style="display: none;">Error al buscar.</p>
    </form>
</div>
