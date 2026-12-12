<section class="relative bg-gradient-to-br from-white via-orange-50 to-amber-50 dark:from-gray-900 dark:via-gray-900 dark:to-gray-800 overflow-hidden transition-colors duration-300">
    <!-- Decorative background elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-orange-200/30 dark:bg-orange-900/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-amber-200/30 dark:bg-amber-900/20 rounded-full blur-3xl"></div>
    </div>

    @include('_announcements')

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-20">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <!-- Left Content -->
            <div class="text-center lg:text-left space-y-8">
                <!-- Badge -->
                <div class="flex flex-wrap items-center gap-3 justify-center lg:justify-start">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 rounded-full shadow-md border border-orange-200 dark:border-orange-900">
                        <span class="relative flex h-3 w-3">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-orange-500"></span>
                        </span>
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Red activa 24/7 en toda Argentina</span>
                    </div>

                    <x-press-pills class="justify-center lg:justify-start" />

                    <x-next-meetup-pill />
                </div>

                <!-- Heading -->
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight">
                    <span class="text-gray-900 dark:text-white">Red de ayuda a</span>
                    <span class="block bg-gradient-to-r from-orange-600 to-amber-600 dark:from-orange-500 dark:to-amber-500 bg-clip-text text-transparent">
                        Mascotas Perdidas
                    </span>
                    <span class="flex items-center gap-2 text-gray-900 dark:text-white">
                        en Argentina
                        <img src="https://twemoji.maxcdn.com/v/latest/svg/1f1e6-1f1f7.svg" alt="Argentina" class="inline w-8 h-8 lg:w-10 lg:h-10">
                    </span>
                </h1>

                <!-- Description -->
                <p class="text-lg sm:text-xl text-gray-600 dark:text-gray-300 max-w-2xl mx-auto lg:mx-0">
                    Buscá a tu mascota en nuestra <span class="font-semibold text-orange-600 dark:text-orange-500">base solidaria</span> o ayudá a otra persona a encontrarla. Nuestra cartelera inteligente te permite <span class="font-semibold text-orange-600 dark:text-orange-500">filtrar por características</span> como raza, zona, tamaño y más. Reporte de avistajes y tránsito <span class="font-semibold text-orange-600 dark:text-orange-500">gratis</span>.
                </p>

                <!-- Quick Sighting CTA -->
                <div class="bg-gradient-to-r from-orange-100 to-amber-100 dark:from-orange-900/30 dark:to-amber-900/30 rounded-2xl p-6 border-2 border-orange-300 dark:border-orange-700 shadow-xl">
                    <div class="flex items-start gap-4 mb-4">
                        <div class="flex-shrink-0">
                            <div class="w-12 h-12 bg-orange-500 dark:bg-orange-600 rounded-full flex items-center justify-center text-2xl shadow-lg">
                                🐾
                            </div>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-orange-900 dark:text-orange-100 mb-1">
                                ¿Viste una mascota en la calle?
                            </h3>
                            <p class="text-sm text-orange-800 dark:text-orange-200">
                                Tu reporte rápido puede reunir una familia • Sin registro • Solo 1 minuto
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('quick-sighting.create') }}"
                       class="block w-full text-center px-6 py-4 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold rounded-xl shadow-lg hover:shadow-2xl transform hover:scale-105 transition-all duration-300">
                        <span class="flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                            Reportar Avistamiento Ahora
                        </span>
                    </a>
                </div>

                <x-quick-sighting-reward-banner class="max-w-xl mx-auto lg:mx-0" />

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                    <a href="{{ route('maps') }}"
                       class="group inline-flex items-center justify-center px-6 py-3 bg-white dark:bg-gray-800 text-gray-900 dark:text-white border-2 border-gray-300 dark:border-gray-700 rounded-xl font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-orange-500 dark:hover:border-orange-500 transition-all duration-300 shadow-md hover:shadow-lg">
                        <svg class="w-5 h-5 mr-2 text-orange-600 dark:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                        Ver Mapa Interactivo
                    </a>

                    <a href="{{ route('search-pets.index') }}"
                       class="group inline-flex items-center justify-center px-6 py-3 bg-white dark:bg-gray-800 text-gray-900 dark:text-white border-2 border-gray-300 dark:border-gray-700 rounded-xl font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-orange-500 dark:hover:border-orange-500 transition-all duration-300 shadow-md hover:shadow-lg">
                        <svg class="w-5 h-5 mr-2 text-orange-600 dark:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        Filtros
                    </a>

                    <a href="{{ route('how-it-works') }}"
                       class="group inline-flex items-center justify-center px-6 py-3 bg-white dark:bg-gray-800 text-gray-900 dark:text-white border-2 border-gray-300 dark:border-gray-700 rounded-xl font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-orange-500 dark:hover:border-orange-500 transition-all duration-300 shadow-md hover:shadow-lg">
                        <svg class="w-5 h-5 mr-2 text-orange-600 dark:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Cómo Funciona
                    </a>
                </div>

                <!-- Trust Indicators -->
                <div class="flex flex-wrap items-center gap-6 justify-center lg:justify-start text-sm text-gray-600 dark:text-gray-400">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span class="font-medium">Red Segura</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span class="font-medium">Sin Publicidad Intrusiva</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/>
                        </svg>
                        <span class="font-medium">Comunidad Activa</span>
                    </div>
                </div>
            </div>

            <!-- Right Content - Image -->
            <div class="relative lg:block">
                <div class="relative">
                    <!-- Floating card effect -->
                    <div class="absolute -inset-4 bg-gradient-to-r from-orange-400 to-amber-400 dark:from-orange-600 dark:to-amber-600 rounded-full opacity-20 blur-2xl"></div>

                    <!-- Main image -->
                    <div class="relative">
                        <img class="w-full max-w-md mx-auto rounded-full shadow-2xl border-8 border-white dark:border-gray-800 transform hover:scale-105 transition-transform duration-500"
                             src="{{ asset('/img/logo/misionmascota-logo-square.png') }}"
                             alt="Misión Mascota Logo">
                    </div>

                    <!-- Floating stats badges -->
                    <div class="absolute top-0 -left-4 bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-4 transform -rotate-6 hover:rotate-0 transition-transform duration-300 hidden md:block">
                        <div class="text-3xl font-bold text-orange-600 dark:text-orange-500">{{ $lostCount ?? '900+' }}</div>
                        <div class="text-xs text-gray-600 dark:text-gray-400 font-medium">Mascotas Buscadas</div>
                    </div>

                    <div class="absolute bottom-0 -right-4 bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-4 transform rotate-6 hover:rotate-0 transition-transform duration-300 hidden md:block">
                        <div class="text-3xl font-bold text-green-600 dark:text-green-500">{{ $foundCount ?? '340+' }}</div>
                        <div class="text-xs text-gray-600 dark:text-gray-400 font-medium">Mascotas Encontradas</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
