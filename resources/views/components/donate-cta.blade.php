<div class="max-w-4xl mx-auto my-10 px-4">
    <!-- Collapsed State - Initial View -->
    <div id="donate-btn" class="group cursor-pointer">
        <div class="relative overflow-hidden bg-gradient-to-r from-pink-500 via-red-500 to-orange-500 dark:from-pink-600 dark:via-red-600 dark:to-orange-600 rounded-2xl shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:scale-105">
            <!-- Decorative background pattern -->
            <div class="absolute inset-0 opacity-20">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white rounded-full blur-3xl"></div>
                <div class="absolute bottom-0 left-0 w-40 h-40 bg-white rounded-full blur-3xl"></div>
            </div>

            <div class="relative p-6 sm:p-8 text-center">
                <div class="flex items-center justify-center gap-3 mb-3">
                    <!-- Animated heart -->
                    <svg class="w-10 h-10 text-white animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                    </svg>
                    <h3 class="text-2xl sm:text-3xl font-black text-white">
                        ¡Tu Amor Puede Reunir Familias!
                    </h3>
                </div>

                <p class="text-white text-lg font-medium mb-4">
                    Tu donación nos ayuda a sostener este sitio al servicio de todos.
                </p>

                <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-sm text-white px-6 py-3 rounded-full font-bold text-lg group-hover:bg-white/30 transition-all duration-300">
                    <span>Ver cómo ayudar</span>
                    <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Expanded State - Full Content -->
    <div id="donate-box" class="hidden mt-6">

        <div class="bg-gradient-to-br from-white to-orange-50 dark:from-gray-800 dark:to-gray-900 shadow-2xl rounded-3xl overflow-hidden border-2 border-orange-200 dark:border-orange-800">
            <!-- Header Section -->
            <div class="bg-gradient-to-r from-orange-500 to-pink-500 dark:from-orange-600 dark:to-pink-600 p-8 text-center">
                <div class="flex items-center justify-center gap-3 mb-4">
                    <span class="text-5xl">🐾</span>
                    <h3 class="text-3xl sm:text-4xl font-black text-white">
                        Ayudanos a Reunir Familias
                    </h3>
                    <span class="text-5xl">💛</span>
                </div>
                <p class="text-white text-lg font-medium max-w-2xl mx-auto">
                    Cada mascota perdida es una familia rota. Tu generosidad puede cambiar eso.
                </p>
            </div>

            <!-- Content Section -->
            <div class="p-8 sm:p-10">
                <!-- Emotional Message -->
                <div class="bg-gradient-to-r from-pink-50 to-orange-50 dark:from-pink-900/20 dark:to-orange-900/20 border-l-4 border-pink-500 dark:border-pink-600 rounded-xl p-6 mb-8">
                    <p class="text-gray-800 dark:text-gray-200 text-lg leading-relaxed italic">
                        "Todos los animales perdidos merecen volver a su hogar. Del otro lado de cada publicación hay lágrimas, angustia y esperanza.
                        <span class="font-bold text-pink-600 dark:text-pink-400">Vos podés ser parte de la solución."</span>
                    </p>
                </div>

                <!-- Impact Grid -->
                <div class="grid md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-lg border-2 border-blue-200 dark:border-blue-800 text-center transform hover:scale-105 transition-transform duration-300">
                        <div class="text-4xl mb-3">📢</div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-2 text-lg">Difusión</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm">
                            Calcos en veterinarias y pet shops en todo el país
                        </p>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-lg border-2 border-purple-200 dark:border-purple-800 text-center transform hover:scale-105 transition-transform duration-300">
                        <div class="text-4xl mb-3">🚀</div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-2 text-lg">Tecnología</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm">
                            Búsqueda inteligente y matching automático
                        </p>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-lg border-2 border-green-200 dark:border-green-800 text-center transform hover:scale-105 transition-transform duration-300">
                        <div class="text-4xl mb-3">🤝</div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-2 text-lg">Voluntarios</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm">
                            Apoyo a rescatistas y colaboradores desinteresados
                        </p>
                    </div>
                </div>

                <!-- What Your Donation Does -->
                <div class="bg-gradient-to-br from-yellow-50 to-orange-50 dark:from-yellow-900/20 dark:to-orange-900/20 rounded-2xl p-8 mb-8 border-2 border-yellow-300 dark:border-yellow-700">
                    <h4 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 flex items-center gap-2">
                        <img src="{{ asset('img/icons/donar.png') }}" alt="" width="32" height="32" class="h-8 w-8 shrink-0" loading="lazy">
                        Tu Donación en Acción
                    </h4>

                    <div class="space-y-4">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 bg-pink-500 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-white font-bold">✓</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-gray-800 dark:text-gray-200 font-semibold mb-1">Mantenemos todo gratis para quienes ayudan</p>
                                <p class="text-gray-600 dark:text-gray-400 text-sm">Herramientas gratuitas para una comunidad de rescatistas y buscadores</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 bg-orange-500 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-white font-bold">✓</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-gray-800 dark:text-gray-200 font-semibold mb-1">Bonificamos casos especiales</p>
                                <p class="text-gray-600 dark:text-gray-400 text-sm">Porque todas las mascotas merecen las mismas oportunidades</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-white font-bold">✓</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-gray-800 dark:text-gray-200 font-semibold mb-1">Seguimos innovando</p>
                                <p class="text-gray-600 dark:text-gray-400 text-sm">Desarrollo constante de nuevas funcionalidades para encontrar más rápido</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CTA Button -->
                <div class="text-center">
                    <a href="{{ config('donations.url') }}"
                       target="_cafecitomm"
                       class="group inline-flex items-center gap-3 px-8 py-6 bg-gradient-to-r from-pink-500 to-orange-500 hover:from-pink-600 hover:to-orange-600 dark:from-pink-600 dark:to-orange-600 dark:hover:from-pink-700 dark:hover:to-orange-700 text-white rounded-2xl font-black text-2xl shadow-2xl hover:shadow-pink-500/50 transform hover:scale-105 transition-all duration-300">
                        <svg class="w-10 h-10 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                        </svg>
                        <span>Quiero Ayudar Ahora</span>
                        <svg class="w-6 h-6 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>

                    <p class="text-gray-500 dark:text-gray-400 text-sm mt-6 max-w-2xl mx-auto">
                        💙 Las donaciones son a voluntad a través de Cafecito. Tu aporte, sin importar el monto,
                        nos permite seguir operando y ayudando a más familias cada día.
                    </p>
                </div>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script @cspNonce type="text/javascript">
document.addEventListener("DOMContentLoaded", () => {

    document.getElementById("donate-box").classList.add("hidden");

    document.getElementById("donate-btn").addEventListener("click", function() {
        document.getElementById("donate-box").classList.remove("hidden");
        document.getElementById("donate-btn").classList.add("hidden");
    });

});
</script>
@endpush
