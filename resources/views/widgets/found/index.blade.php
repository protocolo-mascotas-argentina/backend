<section id="foundPetsWidget" class="relative py-16 sm:py-20 bg-gradient-to-br from-green-50 via-emerald-50 to-green-50 dark:from-gray-900 dark:via-green-900/20 dark:to-gray-900 border-t-4 border-green-600 dark:border-green-700 overflow-hidden transition-colors duration-300">
    <!-- Decorative background pattern -->
    <div class="absolute inset-0 opacity-10 dark:opacity-5 pointer-events-none">
        <div class="absolute top-0 left-0 w-full h-full" style="background-image: repeating-linear-gradient(45deg, transparent, transparent 10px, rgba(34, 197, 94, 0.15) 10px, rgba(34, 197, 94, 0.15) 20px);"></div>
    </div>

    <!-- Decorative shapes -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-10 right-10 w-32 h-32 bg-green-300/20 dark:bg-green-800/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-10 left-10 w-40 h-40 bg-emerald-300/20 dark:bg-emerald-800/20 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 left-1/3 w-24 h-24 bg-teal-300/20 dark:bg-teal-800/20 rounded-full blur-3xl"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <!-- Badge and Location Button -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-6">
                <div class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-green-600 to-emerald-600 dark:from-green-700 dark:to-emerald-700 text-white rounded-full shadow-xl">
                    <span class="text-2xl">🚨</span>
                    <span class="text-sm font-bold uppercase tracking-wider">Mascotas en Tránsito</span>
                </div>
                <button id="enableFoundPetsLocation" class="inline-flex items-center gap-2 px-4 py-2 bg-white/20 hover:bg-white/30 text-gray-700 dark:text-white rounded-lg transition-all duration-200 border-2 border-gray-300 dark:border-white/40 hover:border-gray-400 dark:hover:border-white/60">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                    </svg>
                    <span class="text-sm font-semibold">Ver cerca de mi ubicación</span>
                </button>
            </div>

            <!-- Title -->
            <div class="mb-6">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-black mb-4 tracking-tight">
                    <span class="inline-block bg-gradient-to-r from-green-600 to-emerald-600 dark:from-green-500 dark:to-emerald-500 bg-clip-text text-transparent drop-shadow-sm">
                        Mascotas Encontradas
                    </span>
                </h2>
                <div class="flex items-center justify-center gap-2 mb-4">
                    <span class="text-2xl">🏠</span>
                    <span class="text-2xl">🐕</span>
                    <span class="text-2xl">🐈</span>
                </div>
            </div>

            <!-- Description -->
            <div class="max-w-3xl mx-auto space-y-3">
                <p class="text-base sm:text-lg text-gray-700 dark:text-gray-300 leading-relaxed">
                    Estas mascotas fueron encontradas y están en tránsito buscando a su familia.
                </p>
                <p class="text-base sm:text-lg text-gray-700 dark:text-gray-300 leading-relaxed font-semibold">
                    Si reconocés a alguna, ayudá a reunirla con su hogar.
                </p>
            </div>
        </div>

        <!-- Loading State -->
        <div id="foundPetsLoader" class="flex flex-col items-center justify-center py-16">
            <div class="relative mb-6">
                <!-- Outer ring -->
                <div class="w-20 h-20 border-4 border-green-200 dark:border-green-800 rounded-full"></div>
                <!-- Spinning ring -->
                <div class="absolute inset-0 w-20 h-20 border-4 border-green-600 dark:border-green-500 rounded-full border-t-transparent animate-spin"></div>
                <!-- Center pulse -->
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-8 h-8 bg-emerald-500 dark:bg-emerald-600 rounded-full animate-pulse"></div>
                </div>
            </div>
            <p class="text-green-700 dark:text-green-400 font-bold text-lg mb-2">Buscando avisos de mascotas encontradas...</p>
            <p class="text-gray-600 dark:text-gray-400 text-sm">Revisando casos en tránsito</p>
        </div>

        <!-- Results Container -->
        <div id="foundPetsResults" class="hidden"></div>

        <!-- Error State -->
        <div id="foundPetsError" class="hidden">
            <div class="max-w-md mx-auto bg-green-50 dark:bg-green-900/30 border-2 border-green-300 dark:border-green-700 rounded-2xl p-6 text-center">
                <svg class="w-12 h-12 text-green-600 dark:text-green-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <p class="text-green-700 dark:text-green-400 font-semibold">No pudimos cargar las mascotas encontradas</p>
                <p class="text-green-600 dark:text-green-500 text-sm mt-2">Por favor, intenta recargar la página</p>
            </div>
        </div>
    </div>
</section>

<script @cspNonce>
// Lazy load widget when it enters viewport
const foundPetsObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            // Load pets WITHOUT location by default (no auto-geolocation request)
            fetchFoundPets();
            foundPetsObserver.unobserve(entry.target);
        }
    });
}, {
    rootMargin: '200px' // Start loading 200px before widget is visible
});

document.addEventListener('DOMContentLoaded', () => {
    const widget = document.getElementById('foundPetsWidget');
    const locationButton = document.getElementById('enableFoundPetsLocation');

    foundPetsObserver.observe(widget);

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
                    document.getElementById('foundPetsResults').classList.add('hidden');
                    document.getElementById('foundPetsLoader').classList.remove('hidden');
                    fetchFoundPets(latitude, longitude);

                    // Update button state
                    locationButton.classList.remove('bg-white/20', 'hover:bg-white/30', 'border-gray-300', 'dark:border-white/40');
                    locationButton.classList.add('bg-green-700', 'hover:bg-green-800', 'border-green-800', 'text-white');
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

function fetchFoundPets(latitude = null, longitude = null) {
    const loader = document.getElementById('foundPetsLoader');
    const resultsContainer = document.getElementById('foundPetsResults');
    const errorContainer = document.getElementById('foundPetsError');
        const url = "{{ route('widgets.found.index') }}";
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
                            <div class="relative bg-gradient-to-br from-white to-green-50 dark:from-gray-800 dark:to-gray-800 border-2 border-green-300 dark:border-green-700 rounded-3xl p-10 text-center shadow-2xl overflow-hidden">
                                <!-- Decorative corners -->
                                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-green-400/20 to-emerald-400/20 rounded-bl-full"></div>
                                <div class="absolute bottom-0 left-0 w-32 h-32 bg-gradient-to-tr from-emerald-400/20 to-green-400/20 rounded-tr-full"></div>

                                <div class="relative">
                                    <!-- Info Icon -->
                                    <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-green-100 to-green-200 dark:from-green-900/50 dark:to-green-800/50 rounded-3xl mb-6 shadow-lg">
                                        <svg class="w-12 h-12 text-green-600 dark:text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>

                                    <h3 class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-3">
                                        No hay mascotas encontradas
                                    </h3>
                                    <p class="text-gray-600 dark:text-gray-400 text-base leading-relaxed mb-6">
                                        No encontramos mascotas en tránsito cerca de tu área en este momento.
                                    </p>

                                    <!-- Decorative divider -->
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="text-3xl">🏠</span>
                                        <span class="text-3xl">💚</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    let resultsHtml = `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">`;

                    pets.forEach(pet => {
                        resultsHtml += `
                            <article class="group relative bg-white dark:bg-gray-800 rounded-2xl overflow-hidden border-2 border-green-300 dark:border-green-800 shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                                <!-- Badge Top Left -->
                                <div class="absolute top-0 left-0 z-10">
                                    <div class="bg-gradient-to-r from-green-600 to-emerald-700 text-white text-xs sm:text-sm px-3 py-2 rounded-br-2xl font-bold shadow-lg flex items-center gap-1">
                                        <span class="text-base">🚨</span>
                                        <span>SE BUSCA LA FAMILIA</span>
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
                                            <svg class="w-5 h-5 flex-shrink-0 text-green-500 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span class="flex-1">${pet.area}</span>
                                        </div>

                                        <!-- Days in Transit & Distance -->
                                        <div class="flex items-center gap-2 text-sm">
                                            <svg class="w-5 h-5 text-orange-500 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span class="text-gray-600 dark:text-gray-400">
                                                <strong class="text-green-600 dark:text-green-500">${pet.runtime} días</strong> en tránsito
                                                ${pet.distance !== null ? `<br><span class="text-xs">a ${pet.distance} km de tu ubicación</span>` : ''}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Transit Alert -->
                                    <div class="bg-gradient-to-r from-green-100 to-emerald-100 dark:from-green-900/30 dark:to-emerald-900/30 border-l-4 border-green-500 dark:border-green-600 rounded-lg p-3">
                                        <p class="text-sm text-green-900 dark:text-green-300 font-medium flex items-start gap-2">
                                            <span class="text-base">🏠</span>
                                            <span class="flex-1">Esta mascota busca a su familia</span>
                                        </p>
                                    </div>

                                    <!-- CTA Button -->
                                    <a href="${pet.link}"
                                       target="_blank"
                                       class="group/btn flex items-center justify-between w-full px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-500 hover:from-green-600 hover:to-emerald-600 text-white font-semibold rounded-xl shadow-md hover:shadow-xl transition-all duration-300">
                                        <span>Ver Publicación Completa</span>
                                        <svg class="w-5 h-5 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                        </svg>
                                    </a>
                                </div>

                                <!-- Decorative corner accent -->
                                <div class="absolute bottom-0 right-0 w-20 h-20 bg-gradient-to-tl from-emerald-600/10 to-transparent dark:from-emerald-500/20 rounded-tl-full pointer-events-none"></div>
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
            console.error('Error fetching lost pets:', error);
            loader.classList.add('hidden');
            errorContainer.classList.remove('hidden');
        });
    }
</script>
