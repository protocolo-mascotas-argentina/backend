<section id="ReunitedPetsWidget" class="relative py-16 sm:py-20 bg-gradient-to-br from-pink-50 via-rose-50 to-pink-50 dark:from-gray-900 dark:via-pink-900/20 dark:to-gray-900 border-t-4 border-pink-600 dark:border-pink-700 overflow-hidden transition-colors duration-300">
    <!-- Decorative background pattern -->
    <div class="absolute inset-0 opacity-10 dark:opacity-5 pointer-events-none">
        <div class="absolute top-0 left-0 w-full h-full" style="background-image: repeating-linear-gradient(45deg, transparent, transparent 10px, rgba(236, 72, 153, 0.15) 10px, rgba(236, 72, 153, 0.15) 20px);"></div>
    </div>

    <!-- Decorative shapes -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-10 right-10 w-32 h-32 bg-pink-300/20 dark:bg-pink-800/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-10 left-10 w-40 h-40 bg-rose-300/20 dark:bg-rose-800/20 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 left-1/3 w-24 h-24 bg-fuchsia-300/20 dark:bg-fuchsia-800/20 rounded-full blur-3xl"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <!-- Badge and Location Button -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-6">
                <div class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-pink-600 to-rose-600 dark:from-pink-700 dark:to-rose-700 text-white rounded-full shadow-xl">
                    <span class="text-2xl">❤️</span>
                    <span class="text-sm font-bold uppercase tracking-wider">Historias de Reencuentro</span>
                    <span class="text-2xl">🎉</span>
                </div>
                <button id="enableReunitedPetsLocation" class="inline-flex items-center gap-2 px-4 py-2 bg-white/20 hover:bg-white/30 text-gray-700 dark:text-white rounded-lg transition-all duration-200 border-2 border-gray-300 dark:border-white/40 hover:border-gray-400 dark:hover:border-white/60">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span class="text-sm font-semibold">Ver cerca de mi ubicación</span>
                </button>
            </div>

            <!-- Title -->
            <div class="mb-6">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-black mb-4 tracking-tight">
                    <span class="inline-block bg-gradient-to-r from-pink-600 to-rose-600 dark:from-pink-500 dark:to-rose-500 bg-clip-text text-transparent drop-shadow-sm">
                        Reencuentros Recientes
                    </span>
                </h2>
                <div class="flex items-center justify-center gap-2 mb-4">
                    <span class="text-2xl">❤️</span>
                    <span class="text-2xl">🐕</span>
                    <span class="text-2xl">🐈</span>
                </div>
            </div>

            <!-- Description -->
            <div class="max-w-3xl mx-auto space-y-3">
                <p class="text-base sm:text-lg text-gray-700 dark:text-gray-300 leading-relaxed">
                    Celebremos juntos estas <span class="font-bold text-pink-700 dark:text-pink-400">historias felices</span> de mascotas que volvieron a casa.
                </p>
                <p class="text-base sm:text-lg text-gray-700 dark:text-gray-300 leading-relaxed font-semibold">
                    ¡Cada reencuentro es una victoria para toda la comunidad!
                </p>
            </div>
        </div>

        <!-- Loading State -->
        <div id="ReunitedPetsLoader" class="flex flex-col items-center justify-center py-16">
            <div class="relative mb-6">
                <!-- Outer ring -->
                <div class="w-20 h-20 border-4 border-pink-200 dark:border-pink-800 rounded-full"></div>
                <!-- Spinning ring -->
                <div class="absolute inset-0 w-20 h-20 border-4 border-pink-600 dark:border-pink-500 rounded-full border-t-transparent animate-spin"></div>
                <!-- Center pulse -->
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-8 h-8 bg-rose-500 dark:bg-rose-600 rounded-full animate-pulse"></div>
                </div>
            </div>
            <p class="text-pink-700 dark:text-pink-400 font-bold text-lg mb-2">Buscando reencuentros...</p>
            <p class="text-gray-600 dark:text-gray-400 text-sm">Revisando historias felices</p>
        </div>

        <!-- Results Container -->
        <div id="ReunitedPetsResults" class="hidden"></div>

        <!-- Error State -->
        <div id="ReunitedPetsError" class="hidden">
            <div class="max-w-md mx-auto bg-pink-50 dark:bg-pink-900/30 border-2 border-pink-300 dark:border-pink-700 rounded-2xl p-6 text-center">
                <svg class="w-12 h-12 text-pink-600 dark:text-pink-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <p class="text-pink-700 dark:text-pink-400 font-semibold">No pudimos cargar los reencuentros</p>
                <p class="text-pink-600 dark:text-pink-500 text-sm mt-2">Por favor, intenta recargar la página</p>
            </div>
        </div>
    </div>
</section>

<script @cspNonce>
// Lazy load widget when it enters viewport
const reunitedPetsObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            // Load pets WITHOUT location by default (no auto-geolocation request)
            fetchReunitedPets();
            reunitedPetsObserver.unobserve(entry.target);
        }
    });
}, {
    rootMargin: '200px' // Start loading 200px before widget is visible
});

document.addEventListener('DOMContentLoaded', () => {
    const widget = document.getElementById('ReunitedPetsWidget');
    const locationButton = document.getElementById('enableReunitedPetsLocation');

    reunitedPetsObserver.observe(widget);

    // Location button click handler - only requests geolocation when clicked
    locationButton.addEventListener('click', () => {
        if (navigator.geolocation) {
            locationButton.disabled = true;
            locationButton.innerHTML = `
                <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span class="text-sm font-semibold">Obteniendo ubicación...</span>
            `;

            navigator.geolocation.getCurrentPosition(
                position => {
                    const { latitude, longitude } = position.coords;
                    // Reload widget with location
                    document.getElementById('ReunitedPetsResults').classList.add('hidden');
                    document.getElementById('ReunitedPetsLoader').classList.remove('hidden');
                    fetchReunitedPets(latitude, longitude);

                    // Update button state
                    locationButton.classList.remove('bg-white/20', 'hover:bg-white/30', 'border-gray-300', 'dark:border-white/40');
                    locationButton.classList.add('bg-pink-700', 'hover:bg-pink-800', 'border-pink-800', 'text-white');
                    locationButton.innerHTML = `
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                        </svg>
                        <span class="text-sm font-semibold">Ubicación activada</span>
                    `;
                    locationButton.disabled = false;
                },
                error => {
                    console.warn('Location permission denied or unavailable');
                    locationButton.disabled = false;
                    locationButton.innerHTML = `
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-sm font-semibold">Ubicación no disponible</span>
                    `;
                    setTimeout(() => {
                        locationButton.innerHTML = `
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span class="text-sm font-semibold">Ver cerca de mi ubicación</span>
                        `;
                    }, 3000);
                }
            );
        } else {
            alert('Tu navegador no soporta geolocalización');
        }
    });
});

function fetchReunitedPets(latitude = null, longitude = null) {
    const loader = document.getElementById('ReunitedPetsLoader');
    const resultsContainer = document.getElementById('ReunitedPetsResults');
    const errorContainer = document.getElementById('ReunitedPetsError');
        const url = "{{ route('widgets.reunited.index') }}";
        const params = new URLSearchParams();

        if (latitude !== null && longitude !== null) {
            params.append('latitude', latitude);
            params.append('longitude', longitude);
        }

        fetch(`${url}?${params}`, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            },
        })
        .then(response => response.json())
        .then(data => {
            loader.classList.add('hidden');

            if (data.success) {
                const pets = data.pets;
                if (pets.length === 0) {
                    resultsContainer.innerHTML = `
                        <div class="max-w-lg mx-auto">
                            <div class="relative bg-gradient-to-br from-white to-pink-50 dark:from-gray-800 dark:to-gray-800 border-2 border-pink-300 dark:border-pink-700 rounded-3xl p-10 text-center shadow-2xl overflow-hidden">
                                <!-- Decorative corners -->
                                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-pink-400/20 to-rose-400/20 rounded-bl-full"></div>
                                <div class="absolute bottom-0 left-0 w-32 h-32 bg-gradient-to-tr from-rose-400/20 to-pink-400/20 rounded-tr-full"></div>

                                <div class="relative">
                                    <!-- Heart Icon -->
                                    <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-pink-100 to-pink-200 dark:from-pink-900/50 dark:to-pink-800/50 rounded-3xl mb-6 shadow-lg">
                                        <svg class="w-12 h-12 text-pink-600 dark:text-pink-500" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                        </svg>
                                    </div>

                                    <h3 class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-3">
                                        No hay reencuentros recientes
                                    </h3>
                                    <p class="text-gray-600 dark:text-gray-400 text-base leading-relaxed mb-6">
                                        No encontramos reencuentros cerca de tu área en este momento, pero pronto habrá más historias felices.
                                    </p>

                                    <!-- Decorative divider -->
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="text-3xl">❤️</span>
                                        <span class="text-3xl">🎉</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    let resultsHtml = `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">`;

                    pets.forEach(pet => {
                        resultsHtml += `
                            <article class="group relative bg-white dark:bg-gray-800 rounded-2xl overflow-hidden border-2 border-pink-300 dark:border-pink-800 shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                                <!-- Badge Top Left -->
                                <div class="absolute top-0 left-0 z-10">
                                    <div class="bg-gradient-to-r from-pink-600 to-rose-700 text-white text-xs sm:text-sm px-3 py-2 rounded-br-2xl font-bold shadow-lg flex items-center gap-1">
                                        <span class="text-base">❤️</span>
                                        <span>REENCUENTRO</span>
                                        <span class="text-base">🎉</span>
                                    </div>
                                </div>

                                <!-- Case Number Top Right -->
                                <div class="absolute top-0 right-0 z-10">
                                    <div class="bg-gray-900 dark:bg-gray-700 text-white text-xs px-3 py-2 rounded-bl-2xl font-mono font-semibold shadow-lg">
                                        MMN ${pet.post_id}
                                    </div>
                                </div>

                                <!-- Image -->
                                <div class="relative aspect-[4/3] overflow-hidden bg-gray-100 dark:bg-gray-900">
                                    <img src="${pet.thumbnail}"
                                         alt="${pet.name}"
                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                                         loading="lazy">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                </div>

                                <!-- Content -->
                                <div class="p-5 space-y-3">
                                    <!-- Name -->
                                    <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                        <span class="truncate">${pet.name}</span>
                                    </h3>

                                    <!-- Details -->
                                    <div class="space-y-2">
                                        <p class="text-sm text-gray-700 dark:text-gray-300 font-medium">${pet.details}</p>

                                        ${pet.description ? `
                                            <p class="text-sm text-gray-600 dark:text-gray-400 italic line-clamp-2">${pet.description}</p>
                                        ` : ''}

                                        <!-- Location -->
                                        <div class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-400">
                                            <svg class="w-5 h-5 flex-shrink-0 text-pink-500 dark:text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span class="flex-1">${pet.area}</span>
                                        </div>
                                    </div>

                                    <!-- Reunion Alert -->
                                    <div class="bg-gradient-to-r from-pink-100 to-rose-100 dark:from-pink-900/30 dark:to-rose-900/30 border-l-4 border-pink-500 dark:border-pink-600 rounded-lg p-3">
                                        <p class="text-sm text-pink-900 dark:text-pink-300 font-medium flex items-start gap-2">
                                            <span class="text-base">🎉</span>
                                            <span class="flex-1">¡Historia de reencuentro!</span>
                                        </p>
                                    </div>

                                    <!-- CTA Button -->
                                    <a href="${pet.link}"
                                       target="_blank"
                                       class="group/btn flex items-center justify-between w-full px-4 py-3 bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-semibold rounded-xl shadow-md hover:shadow-xl transition-all duration-300">
                                        <span>Ver Ficha de Mascota</span>
                                        <svg class="w-5 h-5 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                        </svg>
                                    </a>
                                </div>

                                <!-- Decorative corner accent -->
                                <div class="absolute bottom-0 right-0 w-20 h-20 bg-gradient-to-tl from-rose-600/10 to-transparent dark:from-rose-500/20 rounded-tl-full pointer-events-none"></div>
                            </article>
                        `;
                    });

                    resultsHtml += `</div>`;
                    resultsContainer.innerHTML = resultsHtml;
                }
                resultsContainer.classList.remove('hidden');
            } else {
                throw new Error('Failed to load pets');
            }
        })
        .catch(error => {
            console.error('Error fetching reunited pets:', error);
            loader.classList.add('hidden');
            errorContainer.classList.remove('hidden');
        });
    }
</script>
