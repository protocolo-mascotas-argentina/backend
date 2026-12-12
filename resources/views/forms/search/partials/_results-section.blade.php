<div class="w-full bg-white dark:bg-gray-800 p-6 my-4 rounded-lg shadow-lg mx-auto max-w-7xl transition-colors" x-data="{ showFiltersDebug: false }">
    <!-- Results Header -->
    <div class="mb-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Resultados</h2>
                <p x-show="resultsCount > 0" class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    <span x-text="resultsCount"></span> mascota<span x-text="resultsCount === 1 ? '' : 's'"></span> encontrada<span x-text="resultsCount === 1 ? '' : 's'"></span>
                </p>
            </div>

            <div class="flex gap-2">
                <!-- Debug Toggle Button -->
                <button
                    @click="showFiltersDebug = !showFiltersDebug"
                    type="button"
                    class="px-3 py-2 text-xs font-semibold bg-blue-100 dark:bg-blue-900/50 hover:bg-blue-200 dark:hover:bg-blue-900/70 text-blue-800 dark:text-blue-200 rounded-lg transition"
                    x-show="appliedFilters.length > 0"
                >
                    <span x-text="showFiltersDebug ? 'Ocultar filtros' : 'Ver filtros aplicados'"></span>
                </button>

                <!-- View Toggle: Grid / Map -->
                <button
                    @click="toggleResultView()"
                    type="button"
                    class="px-4 py-2 text-sm font-semibold bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-900 dark:text-gray-100 rounded-lg transition flex items-center"
                    x-show="hasResults"
                >
            <svg x-show="!showMap" class="inline w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
            </svg>
            <svg x-show="showMap" class="inline w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
            </svg>
            <span x-text="showMap ? 'Ver Grilla' : 'Ver Mapa'"></span>
        </button>
            </div>
        </div>

        <!-- Debug Info: Applied Filters -->
        <div
            x-show="showFiltersDebug && appliedFilters.length > 0"
            x-cloak
            class="mt-3 p-4 bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-700 rounded-lg text-sm"
        >
            <div class="font-semibold text-blue-900 dark:text-blue-200 mb-2">Filtros Aplicados:</div>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                <template x-for="filter in appliedFilters" :key="filter">
                    <div class="text-blue-800 dark:text-blue-200 font-mono text-xs bg-white dark:bg-gray-800 px-2 py-1 rounded" x-text="filter"></div>
                </template>
            </div>

            <div class="mt-4 pt-4 border-t border-blue-300 dark:border-blue-700" x-show="debugInfo.totalBeforeColorFilter !== undefined">
                <div class="font-semibold text-blue-900 dark:text-blue-200 mb-2">Info de Búsqueda:</div>
                <div class="space-y-1 text-blue-800 dark:text-blue-200">
                    <div>Resultados después de filtros básicos: <span class="font-bold" x-text="debugInfo.totalBeforeColorFilter"></span></div>
                    <div>Resultados después de filtro de color: <span class="font-bold" x-text="debugInfo.totalAfterColorFilter"></span></div>
                    <div>Resultados finales: <span class="font-bold" x-text="debugInfo.finalResults"></span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading State -->
    <div x-show="loading" class="text-center py-12">
        <svg class="animate-spin h-12 w-12 text-indigo-600 dark:text-indigo-400 mx-auto" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <p class="text-gray-600 dark:text-gray-400 mt-4 font-medium">Buscando mascotas...</p>
    </div>

    <!-- Grid View -->
    <div x-show="!loading && !showMap && hasResults">
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
            <template x-for="pet in results" :key="pet.id">
                <li class="relative group"
                    :class="$store.petHistory.isVisited(pet.id, pet.status) ? 'opacity-80' : ''">
                    <div class="aspect-square overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-700 relative">
                        <img
                            :src="pet.thumbnail"
                            :alt="pet.name"
                            class="w-full h-full object-cover group-hover:opacity-75 transition"
                        >
                        <a
                            :href="pet.link"
                            target="_blank"
                            class="absolute inset-0 focus:outline-none"
                        >
                            <span class="sr-only" x-text="'Ver ficha de ' + pet.name"></span>
                        </a>

                        <!-- Status Label -->
                        <div class="absolute bottom-0 left-0 right-0 px-2 py-1.5 text-center text-xs font-bold uppercase tracking-wide shadow-lg"
                             :class="{
                                 'bg-red-600 text-white': pet.status === 'lost',
                                 'bg-green-600 text-white': pet.status === 'found',
                                 'bg-blue-600 text-white': pet.status === 'seen'
                             }">
                            <span x-show="pet.status === 'lost'">Se Busca</span>
                            <span x-show="pet.status === 'found'">En Tránsito</span>
                            <span x-show="pet.status === 'seen'">Avistado</span>
                        </div>

                        <!-- Visited Badge -->
                        <div x-show="$store.petHistory.isVisited(pet.id, pet.status)"
                             class="absolute top-2 left-2 bg-blue-600 text-white text-xs font-semibold px-2 py-1 rounded-md shadow-lg flex items-center gap-1"
                             title="Ya visitaste esta publicación">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Visto</span>
                        </div>

                        <button
                            @click.prevent="discardResult(pet.id)"
                            type="button"
                            class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition"
                            title="Descartar resultado"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    <p class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100 truncate" x-text="pet.name"></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="pet.details"></p>

                    <!-- Collar indicator -->
                    <div class="mt-1 flex items-center gap-1 flex-wrap">
                        <!-- Days indicator with color coding -->
                        <span x-show="pet.daysAgo !== null" class="text-xs font-semibold">
                            <span
                                :class="pet.daysAgo < 30 ? 'text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/30 border-green-200 dark:border-green-700' : 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/30 border-amber-200 dark:border-amber-700'"
                                class="inline-block px-2 py-0.5 rounded-full border"
                            >
                                <span x-text="pet.daysAgo"></span> días
                            </span>
                        </span>

                        <!-- Collar badge -->
                        <span class="text-xs font-semibold">
                            <span
                                :class="pet.collar === 'Y' ? 'text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-700' : 'text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700'"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border"
                                :title="pet.collarDescription || (pet.collar === 'Y' ? 'Con collar' : 'Sin collar')"
                            >
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <circle cx="10" cy="10" r="8" :fill="pet.collar === 'Y' ? 'currentColor' : 'none'" :stroke="pet.collar === 'N' ? 'currentColor' : 'none'" stroke-width="2"/>
                                </svg>
                                <span x-text="pet.collar === 'Y' ? 'Collar' : 'Sin collar'"></span>
                            </span>
                        </span>
                    </div>

                    <!-- Collar description (if available) -->
                    <p x-show="pet.collarDescription" class="text-xs text-gray-600 dark:text-gray-400 mt-1 italic truncate" x-text="pet.collarDescription"></p>

                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1" x-show="pet.distance">
                        <span x-text="Math.round(pet.distance)"></span> km
                    </p>
                </li>
            </template>
        </ul>
    </div>

    <!-- Map View (lazy loaded) -->
    <div x-show="!loading && showMap && hasResults">
        <div id="searchResultsMap" class="w-full h-[600px] rounded-lg bg-gray-200 dark:bg-gray-700"></div>
    </div>

    <!-- Initial State (No search performed yet) -->
    <div x-show="!loading && !hasSearched" class="text-center py-12">
        <svg class="w-24 h-24 text-indigo-300 dark:text-indigo-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <h3 class="text-xl font-semibold text-gray-700 dark:text-gray-300 mb-2">Lista para buscar</h3>
        <p class="text-gray-500 dark:text-gray-400">Ajustá los filtros y hacé clic en "Buscar Mascotas"</p>
    </div>

    <!-- No Results After Search -->
    <div x-show="!loading && hasSearched && !hasResults" class="text-center py-12 max-w-3xl mx-auto px-4">
        <!-- Sad Face Icon -->
        <div class="relative inline-block mb-6">
            <div class="absolute inset-0 bg-yellow-200 dark:bg-yellow-900/30 rounded-full blur-2xl opacity-50 animate-pulse"></div>
            <svg class="relative w-28 h-28 text-yellow-400 dark:text-yellow-500 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>

        <h3 class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-3">No se encontraron mascotas</h3>
        <p class="text-gray-600 dark:text-gray-400 mb-8">Probá modificando los filtros de búsqueda para ampliar los resultados.</p>

        <!-- Dynamic CTA Card -->
        <div class="relative overflow-hidden rounded-2xl shadow-xl transform transition-all hover:scale-[1.02] duration-300">
            <!-- Gradient Background (Dynamic Color) -->
            <div class="absolute inset-0 bg-gradient-to-br" :class="ctaConfig.colorScheme.gradient"></div>

            <!-- Animated Background Pattern -->
            <div class="absolute inset-0 opacity-10">
                <div class="absolute top-0 left-0 w-40 h-40 bg-white rounded-full mix-blend-overlay filter blur-xl animate-blob"></div>
                <div class="absolute top-0 right-0 w-40 h-40 bg-white rounded-full mix-blend-overlay filter blur-xl animate-blob animation-delay-2000"></div>
                <div class="absolute bottom-0 left-20 w-40 h-40 bg-white rounded-full mix-blend-overlay filter blur-xl animate-blob animation-delay-4000"></div>
            </div>

            <!-- Content -->
            <div class="relative px-8 py-10 text-center">
                <!-- Emoji -->
                <div class="text-6xl mb-4 animate-bounce" x-text="ctaConfig.emoji"></div>

                <!-- Title -->
                <h4 class="text-2xl font-bold text-white mb-3" x-text="ctaConfig.title"></h4>

                <!-- Description -->
                <p class="text-base leading-relaxed mb-6 max-w-xl mx-auto" :class="ctaConfig.colorScheme.textAccent" x-text="ctaConfig.description"></p>

                <!-- CTA Button -->
                <a
                    :href="ctaConfig.route"
                    class="inline-flex items-center gap-2 px-8 py-4 font-bold text-lg rounded-xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-200"
                    :class="ctaConfig.colorScheme.buttonBg + ' ' + ctaConfig.colorScheme.buttonText"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span x-text="ctaConfig.buttonText"></span>
                </a>

                <!-- Trust Badge -->
                <div class="mt-6 flex flex-wrap items-center justify-center gap-2 text-sm" :class="ctaConfig.colorScheme.textAccent">
                    <!-- Shield icon for found (free), heart icon for lost (with contribution) -->
                    <svg x-show="ctaConfig.isFound" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <svg x-show="!ctaConfig.isFound" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                    </svg>
                    <span x-text="ctaConfig.trustBadge"></span>
                </div>
            </div>
        </div>

        <!-- Secondary Hint -->
        <p class="mt-6 text-sm text-gray-500 dark:text-gray-400">
            💡 <span class="font-medium">Tip:</span> Las publicaciones activas aumentan significativamente las chances de reencuentro
        </p>
    </div>

    <!-- Custom animations -->
    <style @cspNonce>
        @keyframes blob {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
        }
        .animate-blob {
            animation: blob 7s infinite;
        }
        .animation-delay-2000 {
            animation-delay: 2s;
        }
        .animation-delay-4000 {
            animation-delay: 4s;
        }
    </style>
</div>
