<div class="mb-4">
    <div class="grid grid-cols-1 gap-4">
        <!-- Coat Length -->
        <div>
            <label for="coat_length" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Largo de pelo</label>
            <select
                id="coat_length"
                x-model="filters.coat_length"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
                <option value="">Indistinto</option>
                <option value="0">Sin pelo</option>
                <option value="1">Corto</option>
                <option value="2">Medio</option>
                <option value="3">Largo</option>
            </select>
        </div>

        <!-- Coat Color 1 -->
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Color principal
                <span x-show="!filters.coat_color_1" class="text-gray-500 dark:text-gray-400 font-normal">(indistinto)</span>
            </label>

            <!-- Selected Color Preview -->
            <div
                x-show="filters.coat_color_1"
                class="mb-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-between"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="w-12 h-12 rounded-lg border-2 border-gray-300 dark:border-gray-600"
                        :style="'background-color: ' + filters.coat_color_1"
                    ></div>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Color seleccionado</span>
                </div>
                <button
                    type="button"
                    @click="filters.coat_color_1 = null"
                    class="px-3 py-1 text-xs bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 rounded hover:bg-red-200 dark:hover:bg-red-800 transition"
                >
                    Limpiar
                </button>
            </div>

            <!-- Color Palette Grid -->
            <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                @foreach($coatColors as $color)
                <button
                    type="button"
                    @click="filters.coat_color_1 = '{{ $color }}'"
                    class="group relative flex flex-col items-center gap-1 p-2 rounded-lg border-2 transition-all hover:shadow-md"
                    :class="filters.coat_color_1 === '{{ $color }}' ? 'border-blue-500 dark:border-blue-400 bg-blue-50 dark:bg-blue-900/30' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                >
                    <div
                        class="w-10 h-10 rounded-md border border-gray-300 dark:border-gray-600 transition-transform group-hover:scale-110"
                        style="background-color: {{ $color }}"
                        title="{{ $coatColorLabels[$color] ?? $color }}"
                    ></div>
                    <span class="text-xs text-center text-gray-700 dark:text-gray-300 leading-tight line-clamp-2">
                        {{ $coatColorLabels[$color] ?? $color }}
                    </span>
                    <svg
                        x-show="filters.coat_color_1 === '{{ $color }}'"
                        class="absolute -top-1 -right-1 w-5 h-5 text-blue-600 dark:text-blue-400 bg-white dark:bg-gray-800 rounded-full"
                        fill="currentColor"
                        viewBox="0 0 20 20"
                    >
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                </button>
                @endforeach
            </div>
        </div>

        <!-- Coat Color 2 -->
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Color secundario
                <span x-show="!filters.coat_color_2" class="text-gray-500 dark:text-gray-400 font-normal">(indistinto)</span>
            </label>

            <!-- Selected Color Preview -->
            <div
                x-show="filters.coat_color_2"
                class="mb-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-between"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="w-12 h-12 rounded-lg border-2 border-gray-300 dark:border-gray-600"
                        :style="'background-color: ' + filters.coat_color_2"
                    ></div>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Color seleccionado</span>
                </div>
                <button
                    type="button"
                    @click="filters.coat_color_2 = null"
                    class="px-3 py-1 text-xs bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 rounded hover:bg-red-200 dark:hover:bg-red-800 transition"
                >
                    Limpiar
                </button>
            </div>

            <!-- Color Palette Grid -->
            <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                @foreach($coatColors as $color)
                <button
                    type="button"
                    @click="filters.coat_color_2 = '{{ $color }}'"
                    class="group relative flex flex-col items-center gap-1 p-2 rounded-lg border-2 transition-all hover:shadow-md"
                    :class="filters.coat_color_2 === '{{ $color }}' ? 'border-blue-500 dark:border-blue-400 bg-blue-50 dark:bg-blue-900/30' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                >
                    <div
                        class="w-10 h-10 rounded-md border border-gray-300 dark:border-gray-600 transition-transform group-hover:scale-110"
                        style="background-color: {{ $color }}"
                        title="{{ $coatColorLabels[$color] ?? $color }}"
                    ></div>
                    <span class="text-xs text-center text-gray-700 dark:text-gray-300 leading-tight line-clamp-2">
                        {{ $coatColorLabels[$color] ?? $color }}
                    </span>
                    <svg
                        x-show="filters.coat_color_2 === '{{ $color }}'"
                        class="absolute -top-1 -right-1 w-5 h-5 text-blue-600 dark:text-blue-400 bg-white dark:bg-gray-800 rounded-full"
                        fill="currentColor"
                        viewBox="0 0 20 20"
                    >
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                </button>
                @endforeach
            </div>
        </div>
    </div>
</div>
