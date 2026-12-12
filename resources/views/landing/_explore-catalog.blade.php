<section class="bg-gray-50 dark:bg-gray-800/40 py-16 sm:py-20 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">

            {{-- Cover image --}}
            <div class="relative order-last lg:order-first">
                <div class="absolute -inset-3 bg-gradient-to-br from-indigo-200 to-violet-200 dark:from-indigo-900/50 dark:to-violet-900/50 rounded-3xl opacity-70 blur-2xl"></div>
                <a href="{{ route('browse-pets.index') }}" class="relative block rounded-2xl overflow-hidden shadow-2xl group">
                    <img
                        src="{{ asset('storage/site/sections/pet-posts-filters-cover.jpg') }}"
                        alt="Explorar mascotas con filtros"
                        class="w-full object-cover group-hover:scale-105 transition-transform duration-500"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-indigo-900/50 via-transparent to-transparent"></div>
                    <div class="absolute bottom-0 left-0 right-0 p-6">
                        <span class="inline-flex items-center gap-2 px-4 py-2 bg-white/90 dark:bg-gray-900/90 backdrop-blur-sm text-indigo-700 dark:text-indigo-300 font-bold rounded-xl text-sm shadow">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                            </svg>
                            Explorar con Filtros
                        </span>
                    </div>
                </a>
            </div>

            {{-- Content --}}
            <div class="flex flex-col gap-8">

                {{-- Header --}}
                <div>
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 rounded-full text-sm font-semibold mb-4 border border-indigo-200 dark:border-indigo-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                        </svg>
                        Cartelera con Filtros
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-3">
                        Explorá el Catálogo Completo
                    </h2>
                    <p class="text-gray-600 dark:text-gray-400">
                        Filtrá por especie, sexo, tamaño, largo de pelaje, raza, cola, color y zona con nuestra cartelera interactiva en tiempo real.
                    </p>
                </div>

                {{-- Filter capability chips --}}
                <div class="flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        Especie
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                        Sexo
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                        Tamaño
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-orange-400"></span>
                        Pelaje
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-violet-400"></span>
                        Raza
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-pink-400"></span>
                        Cola
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                        Color
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-full text-sm font-medium text-gray-700 dark:text-gray-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-blue-400"></span>
                        Zona
                    </span>
                </div>

                {{-- Quick filter shortcut cards --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">

                    <a href="{{ route('browse-pets.index', ['condition' => 'lost', 'species' => 'D']) }}"
                       class="group flex flex-col items-center text-center p-4 bg-white dark:bg-gray-800 border-2 border-red-200 dark:border-red-800 hover:border-red-500 dark:hover:border-red-600 rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="w-12 h-12 bg-red-50 dark:bg-red-900/30 rounded-xl flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform duration-300">
                            🐕
                        </div>
                        <span class="font-semibold text-red-600 dark:text-red-400 text-xs leading-tight mb-0.5">Perros Perdidos</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 leading-tight hidden sm:block">Buscados por sus dueños</span>
                    </a>

                    <a href="{{ route('browse-pets.index', ['condition' => 'lost', 'species' => 'C']) }}"
                       class="group flex flex-col items-center text-center p-4 bg-white dark:bg-gray-800 border-2 border-red-200 dark:border-red-800 hover:border-red-500 dark:hover:border-red-600 rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="w-12 h-12 bg-red-50 dark:bg-red-900/30 rounded-xl flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform duration-300">
                            🐈
                        </div>
                        <span class="font-semibold text-red-600 dark:text-red-400 text-xs leading-tight mb-0.5">Gatos Perdidos</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 leading-tight hidden sm:block">Buscados por sus dueños</span>
                    </a>

                    <a href="{{ route('browse-pets.index', ['condition' => 'found', 'species' => 'D']) }}"
                       class="group flex flex-col items-center text-center p-4 bg-white dark:bg-gray-800 border-2 border-green-200 dark:border-green-800 hover:border-green-500 dark:hover:border-green-600 rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="w-12 h-12 bg-green-50 dark:bg-green-900/30 rounded-xl flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform duration-300">
                            🐕
                        </div>
                        <span class="font-semibold text-green-600 dark:text-green-400 text-xs leading-tight mb-0.5">Perros Encontrados</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 leading-tight hidden sm:block">En tránsito buscando dueño</span>
                    </a>

                    <a href="{{ route('browse-pets.index', ['condition' => 'found', 'species' => 'C']) }}"
                       class="group flex flex-col items-center text-center p-4 bg-white dark:bg-gray-800 border-2 border-green-200 dark:border-green-800 hover:border-green-500 dark:hover:border-green-600 rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="w-12 h-12 bg-green-50 dark:bg-green-900/30 rounded-xl flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform duration-300">
                            🐈
                        </div>
                        <span class="font-semibold text-green-600 dark:text-green-400 text-xs leading-tight mb-0.5">Gatos Encontrados</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 leading-tight hidden sm:block">En tránsito buscando dueño</span>
                    </a>

                    <a href="{{ route('browse-pets.index', ['condition' => 'seen']) }}"
                       class="group flex flex-col items-center text-center p-4 bg-white dark:bg-gray-800 border-2 border-blue-200 dark:border-blue-800 hover:border-blue-500 dark:hover:border-blue-600 rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="w-12 h-12 bg-blue-50 dark:bg-blue-900/30 rounded-xl flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform duration-300">
                            👁️
                        </div>
                        <span class="font-semibold text-blue-600 dark:text-blue-400 text-xs leading-tight mb-0.5">Avistamientos</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 leading-tight hidden sm:block">Mascotas vistas sin retener</span>
                    </a>

                    <a href="{{ route('browse-pets.index') }}"
                       class="group flex flex-col items-center text-center p-4 bg-white dark:bg-gray-800 border-2 border-indigo-200 dark:border-indigo-800 hover:border-indigo-500 dark:hover:border-indigo-600 rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1">
                        <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl flex items-center justify-center mb-2 group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                            </svg>
                        </div>
                        <span class="font-semibold text-indigo-600 dark:text-indigo-400 text-xs leading-tight mb-0.5">Ver Todo</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 leading-tight hidden sm:block">Catálogo completo con filtros</span>
                    </a>

                </div>

                {{-- Primary CTA --}}
                <div>
                    <a href="{{ route('browse-pets.index') }}"
                       class="group inline-flex items-center gap-2 px-8 py-4 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white font-bold rounded-xl shadow-lg hover:shadow-2xl transform hover:scale-105 transition-all duration-300">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                        </svg>
                        Explorar con Filtros
                        <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>

            </div>
        </div>
    </div>
</section>
