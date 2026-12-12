<div id="lostPetsWidget" class="p-6 bg-red-500 text-white">
    <h2 class="text-3xl font-semibold text-white text-center mb-4">Alertas de Mascotas Buscadas cerca tuyo</h2>
    <div id="lostPetsLoader" class="text-center">
        <p class="text-white">Buscando avisos de mascotas extraviadas...</p>
    </div>
    <div id="lostPetsResults" class="hidden">
        <!-- Results will be dynamically loaded here -->
    </div>
    <div id="lostPetsError" class="hidden text-red-600 text-sm mt-4">
        No pudimos cargar la lista de mascotas extraviadas.
    </div>
</div>

<script @cspNonce>
document.addEventListener('DOMContentLoaded', () => {
    const widget = document.getElementById('lostPetsWidget');
    const loader = document.getElementById('lostPetsLoader');
    const resultsContainer = document.getElementById('lostPetsResults');
    const errorContainer = document.getElementById('lostPetsError');

    function fetchLostPets(latitude = null, longitude = null) {
        const url = "{{ route('widgets.nearby.index') }}";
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
                    resultsContainer.innerHTML = '<p class="text-white">No encontramos mascotas extraviadas cerca de tu área.</p>';
                } else {
                    let resultsHtml = `
                        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    `;
                    pets.forEach(pet => {
                        resultsHtml += `
                            <li class="rounded-xl shadow p-4 bg-red-100 border border-4 border-red-500 relative">
                                <!-- Red label -->
                                <div class="absolute top-0 left-0 bg-red-600 text-white text-xl font-bold px-4 py-1 rounded-br-xl">
                                    🚨 SE BUSCA
                                </div>
                                <div class="absolute top-0 right-0 bg-red-600 text-white text-xl font-bold px-4 py-1 rounded-br-xl">
                                    Caso N°${pet.post_id}
                                </div>

                                <img src="${pet.thumbnail}" alt="${pet.name} ${pet.description}" class="rounded-md w-full h-64 object-contain mb-2">
                                <h3 class="text-2xl font-bold text-gray-800">${pet.name}</h3>
                                <p class="text-md text-gray-600">${pet.details}</p>
                                <p class="text-md text-gray-600">${pet.area}</p>
                                <p class="text-md text-gray-600">${pet.description}</p>
                                <p class="text-md text-gray-800">
                                    Lleva ${pet.runtime} días de extravío ${pet.distance !== null ? `a ${pet.distance} km respecto de tu ubicación actual` : ''}.
                                </p>
                                <a href="${pet.link}" target="_blank" class="text-blue-500 text-md font-bold underline mt-2 inline-block">
                                    Ver Publicación del Caso
                                </a>
                            </li>
                        `;
                    });
                    resultsHtml += `</ul>`;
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

    function getLocationAndFetchPets() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                position => {
                    const { latitude, longitude } = position.coords;
                    fetchLostPets(latitude, longitude);
                },
                error => {
                    console.warn('Unable to access location. Fetching pets without location.');
                    fetchLostPets(); // Fetch without location
                }
            );
        } else {
            console.warn('Geolocation not supported. Fetching pets without location.');
            fetchLostPets(); // Fetch without location
        }
    }

    // Automatically fetch pets on component load
    getLocationAndFetchPets();
});
</script>
