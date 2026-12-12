<div class="relative overflow-hidden bg-gradient-to-br from-pink-50 via-orange-50 to-yellow-50 dark:from-pink-900/20 dark:via-orange-900/20 dark:to-yellow-900/20 p-6 rounded-2xl shadow-lg border-2 border-pink-200 dark:border-pink-800">
    <!-- Decorative elements -->
    <div class="absolute top-0 right-0 w-20 h-20 bg-pink-200 dark:bg-pink-800 rounded-full blur-2xl opacity-30"></div>
    <div class="absolute bottom-0 left-0 w-24 h-24 bg-orange-200 dark:bg-orange-800 rounded-full blur-2xl opacity-30"></div>

    <div class="relative">
        <!-- Header with hearts -->
        <div class="flex items-center justify-center gap-2 mb-4">
            <svg class="w-6 h-6 text-pink-500 dark:text-pink-400 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
            </svg>
            <h3 class="text-xl font-black text-gray-900 dark:text-white text-center">
                Tu Amor Hace la Diferencia
            </h3>
            <svg class="w-6 h-6 text-pink-500 dark:text-pink-400 animate-pulse" fill="currentColor" viewBox="0 0 20 20" style="animation-delay: 0.5s;">
                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
            </svg>
        </div>

        <!-- Emotional message -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 mb-4 border-l-4 border-pink-500 dark:border-pink-600">
            <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">
                Somos voluntarios que ponemos el 💛 en ayudar a las mascotas perdidas.
                <span class="font-bold text-pink-600 dark:text-pink-400">Tu apoyo mantiene la esperanza viva.</span>
            </p>
        </div>

        <!-- Stats mini grid -->
        <div class="grid grid-cols-3 gap-2 mb-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-3 text-center border border-blue-200 dark:border-blue-800">
                <div class="text-2xl mb-1">🐾</div>
                <div class="text-xs text-gray-600 dark:text-gray-400 font-semibold">Seguro</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg p-3 text-center border border-green-200 dark:border-green-800">
                <div class="text-2xl mb-1">🤝</div>
                <div class="text-xs text-gray-600 dark:text-gray-400 font-semibold">Voluntarios</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg p-3 text-center border border-purple-200 dark:border-purple-800">
                <div class="text-2xl mb-1">💙</div>
                <div class="text-xs text-gray-600 dark:text-gray-400 font-semibold">Con Amor</div>
            </div>
        </div>

        <!-- CTA Button -->
        <a href="{{ config('donations.url') }}"
           target="_blank"
           class="group flex items-center justify-center gap-2 w-full py-4 bg-gradient-to-r from-pink-500 to-orange-500 hover:from-pink-600 hover:to-orange-600 dark:from-pink-600 dark:to-orange-600 dark:hover:from-pink-700 dark:hover:to-orange-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300">
            <svg class="w-6 h-6 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
            </svg>
            <span>Invitar un Cafecito</span>
            <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
            </svg>
        </a>

        <p class="text-xs text-gray-500 dark:text-gray-400 text-center mt-3">
            ✨ Tu aporte, sin importar el monto, ayuda a reunir familias
        </p>
    </div>
</div>
