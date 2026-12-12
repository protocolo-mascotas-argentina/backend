<section x-data="{ show: true }" x-show="show" class="bg-gray-50 dark:bg-gray-800/50 py-16 sm:py-20 transition-colors duration-300">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

    <!-- Report Section -->
    <div class="mb-16">
      <div class="text-center mb-10">
        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-3">
          Reportar Mascota
        </h2>
        <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
          Elegí la opción que se ajuste a tu situación
        </p>
      </div>

      <!-- Quick Sighting Highlight -->
      <div class="max-w-4xl mx-auto mb-8">
        <a href="{{ route('quick-sighting.create') }}"
           class="group block bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 rounded-2xl shadow-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 overflow-hidden">
          <div class="p-6 sm:p-8">
            <div class="flex items-center justify-between gap-6 flex-wrap">
              <div class="flex items-center gap-4 flex-1">
                <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center flex-shrink-0">
                  <span class="text-4xl">🐾</span>
                </div>
                <div class="text-white">
                  <h3 class="text-2xl font-bold mb-1">
                    Avistamiento Rápido
                  </h3>
                  <p class="text-orange-100 text-sm">
                    Reportá en 1 minuto • Sin registro • Súper rápido
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-2 px-6 py-3 bg-white text-orange-600 rounded-xl font-bold shadow-lg group-hover:shadow-xl transition-all">
                <span>Reportar Ahora</span>
                <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
              </div>
            </div>
          </div>
        </a>
      </div>

      <!-- Report Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 max-w-5xl mx-auto">
        <!-- Lost Dog -->
        <a href="{{ route('lost-dogs.create') }}"
           class="group bg-white dark:bg-gray-800 border-2 border-red-200 dark:border-red-800 hover:border-red-500 dark:hover:border-red-600 rounded-2xl overflow-hidden shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
          <div class="aspect-square w-full bg-gradient-to-br from-red-50 to-orange-50 dark:from-red-900/20 dark:to-orange-900/20 flex items-center justify-center p-6">
            <img src="{{ asset('/storage/site/buttons/lost-dog.webp') }}"
                 alt="Busco a mi perro"
                 class="w-32 h-32 object-cover rounded-xl group-hover:scale-110 transition-transform duration-300">
          </div>
          <div class="p-4 text-center">
            <h3 class="text-lg font-bold text-red-600 dark:text-red-500 mb-1">Busco a mi Perro</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">Reportá tu perro perdido</p>
          </div>
        </a>

        <!-- Lost Cat -->
        <a href="{{ route('lost-cats.create') }}"
           class="group bg-white dark:bg-gray-800 border-2 border-red-200 dark:border-red-800 hover:border-red-500 dark:hover:border-red-600 rounded-2xl overflow-hidden shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
          <div class="aspect-square w-full bg-gradient-to-br from-red-50 to-orange-50 dark:from-red-900/20 dark:to-orange-900/20 flex items-center justify-center p-6">
            <img src="{{ asset('/storage/site/buttons/lost-cat.webp') }}"
                 alt="Busco a mi gato"
                 class="w-32 h-32 object-cover rounded-xl group-hover:scale-110 transition-transform duration-300">
          </div>
          <div class="p-4 text-center">
            <h3 class="text-lg font-bold text-red-600 dark:text-red-500 mb-1">Busco a mi Gato</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">Reportá tu gato perdido</p>
          </div>
        </a>

        <!-- Found Dog -->
        <a href="{{ route('found-dogs.create') }}"
           class="group bg-white dark:bg-gray-800 border-2 border-green-200 dark:border-green-800 hover:border-green-500 dark:hover:border-green-600 rounded-2xl overflow-hidden shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
          <div class="aspect-square w-full bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 flex items-center justify-center p-6">
            <img src="{{ asset('/storage/site/buttons/found-dog.webp') }}"
                 alt="Encontré un perro"
                 class="w-32 h-32 object-cover rounded-xl group-hover:scale-110 transition-transform duration-300">
          </div>
          <div class="p-4 text-center">
            <h3 class="text-lg font-bold text-green-600 dark:text-green-500 mb-1">Encontré un Perro</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">Reportá un perro encontrado</p>
          </div>
        </a>

        <!-- Found Cat -->
        <a href="{{ route('found-cats.create') }}"
           class="group bg-white dark:bg-gray-800 border-2 border-green-200 dark:border-green-800 hover:border-green-500 dark:hover:border-green-600 rounded-2xl overflow-hidden shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
          <div class="aspect-square w-full bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 flex items-center justify-center p-6">
            <img src="{{ asset('/storage/site/buttons/found-cat.webp') }}"
                 alt="Encontré un gato"
                 class="w-32 h-32 object-cover rounded-xl group-hover:scale-110 transition-transform duration-300">
          </div>
          <div class="p-4 text-center">
            <h3 class="text-lg font-bold text-green-600 dark:text-green-500 mb-1">Encontré un Gato</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">Reportá un gato encontrado</p>
          </div>
        </a>
      </div>
    </div>

    <!-- Browse & Track Section -->
    <div class="grid md:grid-cols-2 gap-8 max-w-6xl mx-auto">
      <!-- Browse -->
      <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 text-center md:text-left">
          Consultar Casos
        </h2>
        <div class="space-y-3">
          <a href="{{ route('listing.lost.index') }}"
             class="group flex items-center gap-4 p-4 bg-white dark:bg-gray-800 border-2 border-red-200 dark:border-red-800 hover:border-red-500 dark:hover:border-red-600 rounded-xl shadow-sm hover:shadow-lg transition-all duration-300">
            <div class="flex-shrink-0 w-12 h-12 bg-red-100 dark:bg-red-900/50 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
              <svg class="w-6 h-6 text-red-600 dark:text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
              </svg>
            </div>
            <span class="font-semibold text-gray-900 dark:text-white">Mascotas Perdidas</span>
          </a>

          <a href="{{ route('listing.found.index') }}"
             class="group flex items-center gap-4 p-4 bg-white dark:bg-gray-800 border-2 border-green-200 dark:border-green-800 hover:border-green-500 dark:hover:border-green-600 rounded-xl shadow-sm hover:shadow-lg transition-all duration-300">
            <div class="flex-shrink-0 w-12 h-12 bg-green-100 dark:bg-green-900/50 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
              <svg class="w-6 h-6 text-green-600 dark:text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
              </svg>
            </div>
            <span class="font-semibold text-gray-900 dark:text-white">Mascotas Encontradas</span>
          </a>

          <a href="{{ route('listing.seen.index') }}"
             class="group flex items-center gap-4 p-4 bg-white dark:bg-gray-800 border-2 border-blue-200 dark:border-blue-800 hover:border-blue-500 dark:hover:border-blue-600 rounded-xl shadow-sm hover:shadow-lg transition-all duration-300">
            <div class="flex-shrink-0 w-12 h-12 bg-blue-100 dark:bg-blue-900/50 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
              <svg class="w-6 h-6 text-blue-600 dark:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
              </svg>
            </div>
            <span class="font-semibold text-gray-900 dark:text-white">Mascotas Avistadas</span>
          </a>
        </div>
      </div>

      <!-- Track & Support -->
      <div class="space-y-8">
        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 text-center md:text-left">
            Seguimiento
          </h2>
          <div class="space-y-3">
            <a href="{{ route('pet.matches.index') }}"
               class="group flex items-center gap-4 p-4 bg-white dark:bg-gray-800 border-2 border-indigo-200 dark:border-indigo-800 hover:border-indigo-500 dark:hover:border-indigo-600 rounded-xl shadow-sm hover:shadow-lg transition-all duration-300">
              <div class="flex-shrink-0 w-12 h-12 bg-indigo-100 dark:bg-indigo-900/50 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 3.75H6A2.25 2.25 0 003.75 6v1.5M16.5 3.75H18A2.25 2.25 0 0120.25 6v1.5m0 9V18A2.25 2.25 0 0118 20.25h-1.5m-9 0H6A2.25 2.25 0 013.75 18v-1.5M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
              </div>
              <span class="font-semibold text-gray-900 dark:text-white">Posibles Coincidencias</span>
            </a>

            <a href="{{ route('pet.sightseeings.index') }}"
               class="group flex items-center gap-4 p-4 bg-white dark:bg-gray-800 border-2 border-indigo-200 dark:border-indigo-800 hover:border-indigo-500 dark:hover:border-indigo-600 rounded-xl shadow-sm hover:shadow-lg transition-all duration-300">
              <div class="flex-shrink-0 w-12 h-12 bg-indigo-100 dark:bg-indigo-900/50 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
              </div>
              <span class="font-semibold text-gray-900 dark:text-white">Avistamientos Reportados</span>
            </a>
          </div>
        </div>

        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 text-center md:text-left">
            Comunidad
          </h2>
          <div class="space-y-3">
            <a href="{{ config('donations.url') }}"
               target="_blank"
               class="group flex items-center gap-4 p-4 bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 rounded-xl shadow-md hover:shadow-xl transition-all duration-300">
              <div class="flex-shrink-0 w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                  <path d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z"/>
                </svg>
              </div>
              <span class="font-semibold text-white">Apoyar la Causa</span>
            </a>

            <a href="{{ route('testimonials.index') }}"
               class="group flex items-center gap-4 p-4 bg-white dark:bg-gray-800 border-2 border-purple-200 dark:border-purple-800 hover:border-purple-500 dark:hover:border-purple-600 rounded-xl shadow-sm hover:shadow-lg transition-all duration-300">
              <div class="flex-shrink-0 w-12 h-12 bg-purple-100 dark:bg-purple-900/50 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                <svg class="w-6 h-6 text-purple-600 dark:text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
              </div>
              <span class="font-semibold text-gray-900 dark:text-white">Compartir Testimonio</span>
            </a>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>
