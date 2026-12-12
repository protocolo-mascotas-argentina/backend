@extends('layouts.landing')

@section('title', 'Buscar Mascota')

@push('head')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
<style @cspNonce>
    .ts-wrapper .ts-control {
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
    }
</style>
<script @cspNonce>
// Register Alpine component before Alpine initializes
document.addEventListener('alpine:init', () => {
    Alpine.data('searchPets', (initialFilters, dogBreeds, catBreeds, coatColors, tags) => ({
        // State
        filters: { ...initialFilters },
        results: [],
        resultsCount: 0,
        loading: false,
        advancedOpen: false,
        showMap: false,
        userLocation: null,
        tomSelectInstance: null,
        appliedFilters: [],
        debugInfo: {},
        map: null,
        markers: [],
        hasSearched: false, // Track if user has performed a search

        // Computed
        get hasResults() {
            return this.results.length > 0;
        },

        get currentBreeds() {
            return this.filters.species === 'D' ? dogBreeds :
                   this.filters.species === 'C' ? catBreeds : dogBreeds;
        },

        get ctaConfig() {
            // Determine the opposite action to suggest
            const isDog = this.filters.species === 'D';
            const isCat = this.filters.species === 'C';
            const condition = this.filters.condition;

            let route = '';
            let title = '';
            let description = '';
            let buttonText = '';
            let emoji = '';
            let colorScheme = {};
            let trustBadge = '';
            let isFound = false; // Track if we're suggesting a "found" post

            if (condition === 'found') {
                // User is searching for found pets → they probably LOST their pet
                // Lost pets = RED theme
                isFound = false;
                colorScheme = {
                    gradient: 'from-red-500 via-rose-500 to-pink-600 dark:from-red-600 dark:via-rose-600 dark:to-pink-700',
                    textAccent: 'text-red-50 dark:text-red-100',
                    buttonBg: 'bg-white hover:bg-red-50',
                    buttonText: 'text-red-600'
                };
                trustBadge = 'Contacto vía WhatsApp • Plazo Extendible Sin Cargo';

                if (isDog) {
                    route = '{{ route("lost-dogs.create") }}';
                    title = '¿Perdiste a tu perro?';
                    description = 'Publicá a tu perro perdido y te ayudamos a encontrarlo. Recibirás notificaciones cuando alguien encuentre un perro con características similares.';
                    buttonText = 'Publicar mi perro perdido';
                    emoji = '🐕';
                } else if (isCat) {
                    route = '{{ route("lost-cats.create") }}';
                    title = '¿Perdiste a tu gato?';
                    description = 'Publicá a tu gato perdido y te ayudamos a encontrarlo. Recibirás notificaciones cuando alguien encuentre un gato con características similares.';
                    buttonText = 'Publicar mi gato perdido';
                    emoji = '🐈';
                } else {
                    route = '{{ route("lost-dogs.create") }}';
                    title = '¿Perdiste a tu mascota?';
                    description = 'Publicá a tu mascota perdida y te ayudamos a encontrarla. Recibirás notificaciones cuando aparezcan coincidencias.';
                    buttonText = 'Publicar mascota perdida';
                    emoji = '🐾';
                }
            } else if (condition === 'lost') {
                // User is searching for lost pets → they probably FOUND a pet
                // Found pets = GREEN theme, totally free
                isFound = true;
                colorScheme = {
                    gradient: 'from-green-500 via-emerald-500 to-teal-600 dark:from-green-600 dark:via-emerald-600 dark:to-teal-700',
                    textAccent: 'text-green-50 dark:text-green-100',
                    buttonBg: 'bg-white hover:bg-green-50',
                    buttonText: 'text-green-600'
                };
                trustBadge = '¡Totalmente Gratis! • Notificaciones automáticas • Sin límite de tiempo';

                if (isDog) {
                    route = '{{ route("found-dogs.create") }}';
                    title = '¿Encontraste un perro?';
                    description = 'Publicá al perro que encontraste para ayudar a su familia a localizarlo. Tu publicación será visible para quienes están buscando a su mascota perdida.';
                    buttonText = 'Publicar perro encontrado';
                    emoji = '🦮';
                } else if (isCat) {
                    route = '{{ route("found-cats.create") }}';
                    title = '¿Encontraste un gato?';
                    description = 'Publicá al gato que encontraste para ayudar a su familia a localizarlo. Tu publicación será visible para quienes están buscando a su mascota perdida.';
                    buttonText = 'Publicar gato encontrado';
                    emoji = '🐱';
                } else {
                    route = '{{ route("found-dogs.create") }}';
                    title = '¿Encontraste una mascota?';
                    description = 'Publicá a la mascota que encontraste para ayudar a su familia a localizarla. Tu publicación será visible para quienes están buscando.';
                    buttonText = 'Publicar mascota encontrada';
                    emoji = '🐾';
                }
            } else {
                // Seen pets - default to lost (RED theme)
                isFound = false;
                colorScheme = {
                    gradient: 'from-red-500 via-rose-500 to-pink-600 dark:from-red-600 dark:via-rose-600 dark:to-pink-700',
                    textAccent: 'text-red-50 dark:text-red-100',
                    buttonBg: 'bg-white hover:bg-red-50',
                    buttonText: 'text-red-600'
                };
                trustBadge = 'Notificaciones automáticas • Sin límite de tiempo';

                if (isDog) {
                    route = '{{ route("lost-dogs.create") }}';
                    title = '¿Es tu perro?';
                    description = 'Si estás buscando a tu perro, publicá su caso para mantener la búsqueda activa y recibir notificaciones automáticas.';
                    buttonText = 'Publicar perro perdido';
                    emoji = '🐕';
                } else if (isCat) {
                    route = '{{ route("lost-cats.create") }}';
                    title = '¿Es tu gato?';
                    description = 'Si estás buscando a tu gato, publicá su caso para mantener la búsqueda activa y recibir notificaciones automáticas.';
                    buttonText = 'Publicar gato perdido';
                    emoji = '🐈';
                } else {
                    route = '{{ route("lost-dogs.create") }}';
                    title = '¿Es tu mascota?';
                    description = 'Si estás buscando a tu mascota, publicá su caso para mantener la búsqueda activa y recibir notificaciones.';
                    buttonText = 'Publicar mascota perdida';
                    emoji = '🐾';
                }
            }

            return { route, title, description, buttonText, emoji, colorScheme, trustBadge, isFound };
        },

        // Initialization
        init() {
            this.initGeolocation();
            this.$nextTick(() => {
                this.initTomSelect();
                this.initAutoRefreshListeners();
                this.updateBreedOptions(); // Initialize breed options on load
            });
        },

        initializeFromUrl() {
            const params = new URLSearchParams(window.location.search);
            if (params.has('condition') || params.has('species') || params.has('city')) {
                this.$nextTick(() => this.performSearch(false));
            }
        },

        initGeolocation() {
            // Try to detect location automatically but don't force it
            if (!navigator.geolocation) {
                console.log('Geolocation not supported by browser');
                return;
            }

            if (this.filters.city || this.filters.latitude) {
                console.log('Location already set, skipping auto-detection');
                return;
            }

            console.log('Requesting device location...');
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.userLocation = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };

                    // Auto-apply only if no location is set yet
                    if (!this.filters.latitude && !this.filters.longitude && !this.filters.city) {
                        this.filters.latitude = position.coords.latitude;
                        this.filters.longitude = position.coords.longitude;
                        console.log('Device location detected and applied:', this.userLocation);
                    }
                },
                (error) => {
                    console.warn('Geolocation error:', error.code, error.message);

                    // Log specific error types for debugging
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            console.warn('User denied geolocation permission');
                            break;
                        case error.POSITION_UNAVAILABLE:
                            console.warn('Location information unavailable');
                            break;
                        case error.TIMEOUT:
                            console.warn('Geolocation request timed out');
                            break;
                        default:
                            console.warn('Unknown geolocation error');
                    }
                },
                {
                    enableHighAccuracy: false,
                    timeout: 10000,
                    maximumAge: 300000 // Cache for 5 minutes
                }
            );
        },

        initTomSelect() {
            const tagSelect = document.getElementById('tags');
            if (tagSelect && typeof TomSelect !== 'undefined') {
                this.tomSelectInstance = new TomSelect(tagSelect, {
                    plugins: ['remove_button'],
                    maxItems: 5,
                    onItemAdd: () => this.updateTagsFilter(),
                    onItemRemove: () => this.updateTagsFilter()
                });
            }
        },

        updateTagsFilter() {
            const tagSelect = document.getElementById('tags');
            if (tagSelect) {
                this.filters.tags = Array.from(tagSelect.selectedOptions).map(o => o.value);
            }
        },

        initAutoRefreshListeners() {
            // Only watch species to update breed options, but don't auto-search
            // User must click "Buscar Mascotas" button to trigger search
            this.$watch('filters.species', () => {
                this.updateBreedOptions();
            });
            // Removed auto-search on filter changes to prevent blank searches on load
            // this.$watch('filters.condition', () => this.debouncedSearch());
            // this.$watch('filters.state', () => this.debouncedSearch());
            // this.$watch('filters.city', () => this.debouncedSearch());
            // this.$watch('filters.radius', () => this.debouncedSearch());
        },

        debouncedSearch() {
            clearTimeout(this._searchTimeout);
            this._searchTimeout = setTimeout(() => this.performSearch(), 800);
        },

        updateBreedOptions() {
            this.filters.breed_id = '';

            // Manually update breed select options based on species
            const breedSelect = document.getElementById('breed_id');
            if (!breedSelect) {
                console.warn('Breed select element not found');
                return;
            }

            breedSelect.innerHTML = '<option value="">Indistinto (Todas las razas)</option>';

            const breeds = this.currentBreeds;
            console.log('Updating breeds for species:', this.filters.species, 'Total breeds:', Object.keys(breeds).length);

            // Separate Mestizo from other breeds
            let mestizoId = null;
            const otherBreeds = {};

            for (const [breedId, breedName] of Object.entries(breeds)) {
                if (breedName === '(Mestizo)') {
                    mestizoId = breedId;
                } else {
                    otherBreeds[breedId] = breedName;
                }
            }

            // Add Mestizo first if it exists
            if (mestizoId) {
                const option = document.createElement('option');
                option.value = mestizoId;
                option.textContent = '(Mestizo)';
                breedSelect.appendChild(option);
            }

            // Add a separator optgroup
            if (mestizoId) {
                const separator = document.createElement('option');
                separator.disabled = true;
                separator.textContent = '──────────────────';
                breedSelect.appendChild(separator);
            }

            // Add all other breeds alphabetically
            for (const [breedId, breedName] of Object.entries(otherBreeds)) {
                const option = document.createElement('option');
                option.value = breedId;
                option.textContent = breedName;
                breedSelect.appendChild(option);
            }
        },

        async performSearch(updateUrl = true) {
            this.loading = true;
            this.hasSearched = true; // Mark that user has performed a search
            try {
                const params = new URLSearchParams();
                Object.entries(this.filters).forEach(([key, value]) => {
                    if (value !== null && value !== '' && value !== undefined) {
                        if (Array.isArray(value)) {
                            value.forEach(v => params.append(`${key}[]`, v));
                        } else {
                            params.append(key, value);
                        }
                    }
                });

                if (updateUrl) {
                    const newUrl = `${window.location.pathname}?${params.toString()}`;
                    window.history.pushState({}, '', newUrl);
                }

                const response = await fetch(`/api/buscar?${params.toString()}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();
                if (data.success) {
                    this.results = data.pets || [];
                    this.resultsCount = this.results.length;
                    this.appliedFilters = data.appliedFilters || [];
                    this.debugInfo = data.debug || {};

                    console.log('Applied filters:', this.appliedFilters);
                    console.log('Debug info:', this.debugInfo);
                } else {
                    this.results = [];
                    this.resultsCount = 0;
                }
            } catch (error) {
                console.error('Search error:', error);
                if (typeof window.Swal !== 'undefined') {
                    window.Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Hubo un error al realizar la búsqueda. Por favor, intenta nuevamente.'
                    });
                }
            } finally {
                this.loading = false;
            }
        },

        toggleResultView() {
            this.showMap = !this.showMap;
            if (this.showMap && this.hasResults) {
                this.$nextTick(() => this.initializeMap());
            }
        },

        initializeMap() {
            if (!window.google || !window.google.maps) {
                console.error('Google Maps not loaded yet');
                return;
            }

            const mapElement = document.getElementById('searchResultsMap');
            if (!mapElement) {
                console.error('Map element not found');
                return;
            }

            // Clear existing markers
            this.markers.forEach(marker => marker.setMap(null));
            this.markers = [];

            // Calculate center based on results or user location
            let centerLat = this.filters.latitude || -34.603722;
            let centerLng = this.filters.longitude || -58.381592;

            if (this.results.length > 0) {
                const avgLat = this.results.reduce((sum, pet) => sum + pet.latitude, 0) / this.results.length;
                const avgLng = this.results.reduce((sum, pet) => sum + pet.longitude, 0) / this.results.length;
                centerLat = avgLat;
                centerLng = avgLng;
            }

            // Create or update map
            if (!this.map) {
                this.map = new google.maps.Map(mapElement, {
                    zoom: 11,
                    center: { lat: centerLat, lng: centerLng },
                    styles: [
                        { "featureType": "poi", "stylers": [{"visibility": "off"}] },
                        { "featureType": "transit", "stylers": [{"visibility": "off"}] },
                        { "featureType": "road", "stylers": [{"visibility": "simplified"}] },
                        { "featureType": "landscape", "stylers": [{"visibility": "simplified"}] },
                        { "featureType": "administrative", "stylers": [{"visibility": "simplified"}] }
                    ]
                });
            } else {
                this.map.setCenter({ lat: centerLat, lng: centerLng });
            }

            // Add markers for each result
            const existingPositions = new Map();

            this.results.forEach(pet => {
                const key = `${pet.latitude.toFixed(5)}_${pet.longitude.toFixed(5)}`;
                let count = existingPositions.get(key) || 0;
                existingPositions.set(key, count + 1);

                const offset = count * 0.0001;
                const position = {
                    lat: pet.latitude + offset,
                    lng: pet.longitude + offset
                };

                const pinUrl = this.getPinUrl(pet.status);

                const marker = new google.maps.Marker({
                    position: position,
                    map: this.map,
                    icon: {
                        url: pinUrl,
                        scaledSize: new google.maps.Size(40, 40)
                    },
                    title: pet.name
                });

                const infowindow = new google.maps.InfoWindow({
                    content: `
                        <div class="p-2">
                            <h3 class="text-lg font-bold mb-2">${pet.name || 'Sin nombre'}</h3>
                            <img src="${pet.thumbnail}" class="w-48 h-48 object-cover rounded-lg mb-2" alt="${pet.name}">
                            <p class="text-sm text-gray-600 mb-2">${pet.details}</p>
                            ${pet.distance ? `<p class="text-xs text-gray-500 mb-2">${Math.round(pet.distance)} km de distancia</p>` : ''}
                            <a href="${pet.link}" target="_blank" class="inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold">Ver Ficha</a>
                        </div>
                    `
                });

                marker.addListener('click', () => {
                    infowindow.open(this.map, marker);
                    marker.setIcon({
                        url: this.getVisitedPinUrl(pet.status),
                        scaledSize: new google.maps.Size(40, 40)
                    });
                });

                this.markers.push(marker);
            });
        },

        getPinUrl(status) {
            switch(status) {
                case 'lost':
                    return 'https://maps.google.com/mapfiles/ms/icons/red.png';
                case 'found':
                    return 'https://maps.google.com/mapfiles/ms/icons/green.png';
                case 'seen':
                    return 'https://maps.google.com/mapfiles/ms/icons/blue.png';
                default:
                    return 'https://maps.google.com/mapfiles/ms/icons/yellow.png';
            }
        },

        getVisitedPinUrl(status) {
            switch(status) {
                case 'lost':
                    return 'https://maps.google.com/mapfiles/ms/icons/red-dot.png';
                case 'found':
                    return 'https://maps.google.com/mapfiles/ms/icons/green-dot.png';
                case 'seen':
                    return 'https://maps.google.com/mapfiles/ms/icons/blue-dot.png';
                default:
                    return 'https://maps.google.com/mapfiles/ms/icons/yellow-dot.png';
            }
        },

        discardResult(petId) {
            this.results = this.results.filter(r => r.id !== petId);
            this.resultsCount = this.results.length;
        },

        clearLocation() {
            this.filters.latitude = null;
            this.filters.longitude = null;
            this.filters.city = '';
            this.filters.state = '';
            this.userLocation = null;
        },

        requestDeviceLocation() {
            if (!navigator.geolocation) {
                if (typeof window.Swal !== 'undefined') {
                    window.Swal.fire({
                        icon: 'error',
                        title: 'Geolocalización no disponible',
                        text: 'Tu navegador no soporta geolocalización. Por favor, ingresa manualmente la ciudad.'
                    });
                }
                return;
            }

            console.log('Requesting device location (explicit user action)...');

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.userLocation = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };
                    this.filters.latitude = position.coords.latitude;
                    this.filters.longitude = position.coords.longitude;
                    this.filters.city = '';
                    this.filters.state = '';
                    console.log('Device location successfully detected:', this.userLocation);

                    // Optional: Show success feedback
                    if (typeof window.Swal !== 'undefined') {
                        window.Swal.fire({
                            icon: 'success',
                            title: 'Ubicación detectada',
                            text: `Coordenadas: ${position.coords.latitude.toFixed(4)}, ${position.coords.longitude.toFixed(4)}`,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                },
                (error) => {
                    console.error('Geolocation error:', error.code, error.message);

                    let errorMessage = 'No se pudo obtener tu ubicación. ';
                    let errorDetails = '';

                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorDetails = 'Has bloqueado el acceso a tu ubicación. Por favor, habilitá el permiso de ubicación en tu navegador e intentá nuevamente.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorDetails = 'La información de ubicación no está disponible en este momento. Por favor, intentá nuevamente o ingresá la ciudad manualmente.';
                            break;
                        case error.TIMEOUT:
                            errorDetails = 'La solicitud de ubicación tardó demasiado. Por favor, verificá tu conexión e intentá nuevamente.';
                            break;
                        default:
                            errorDetails = 'Ocurrió un error desconocido. Por favor, ingresá la ciudad manualmente.';
                    }

                    if (typeof window.Swal !== 'undefined') {
                        window.Swal.fire({
                            icon: 'error',
                            title: 'Error de ubicación',
                            text: errorMessage + errorDetails
                        });
                    }
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        },

        useManualLocation() {
            this.filters.latitude = null;
            this.filters.longitude = null;
            this.userLocation = null;
            // Keep existing city/state if any
        },

        onManualLocationChange() {
            if (this.filters.city && this.filters.state) {
                clearTimeout(this._geocodeTimeout);
                this._geocodeTimeout = setTimeout(() => this.geocodeManualLocation(), 800);
            }
        },

        async geocodeManualLocation() {
            if (!this.filters.city || !this.filters.state) return;

            const address = `${this.filters.city}, ${this.filters.state}, Argentina`;

            try {
                // Use Google Geocoding API
                const response = await fetch(`https://maps.googleapis.com/maps/api/geocode/json?address=${encodeURIComponent(address)}&key={{ $apikey }}`);
                const data = await response.json();

                if (data.status === 'OK' && data.results.length > 0) {
                    const location = data.results[0].geometry.location;
                    this.filters.latitude = location.lat;
                    this.filters.longitude = location.lng;
                    console.log('Manual location geocoded:', address, location);
                } else {
                    console.warn('Geocoding failed for:', address, data.status);
                }
            } catch (error) {
                console.error('Geocoding error:', error);
            }
        },

        resetForm() {
            this.filters = {
                condition: 'lost',
                species: '{{ \App\Utils\Enums\Species::DOG->value }}',
                gender: 'U',
                city: '',
                state: '',
                radius: 35,
                pet_name: '',
                breed_id: '',
                age_range: '',
                size: null,
                coat_length: null,
                coat_color_1: null,
                coat_color_2: null,
                tail_length: null,
                collar: null,
                tags: [],
                extended_mode: '1',
                day: new Date().getDate(),
                month: new Date().getMonth() + 1,
                year: new Date().getFullYear(),
                latitude: null,
                longitude: null
            };
            this.results = [];
            this.resultsCount = 0;
            this.appliedFilters = [];
            this.debugInfo = {};
            this.hasSearched = false; // Reset search state

            if (this.tomSelectInstance) {
                this.tomSelectInstance.clear();
            }

            this.$nextTick(() => {
                this.updateBreedOptions();
            });

            const newUrl = window.location.pathname;
            window.history.pushState({}, '', newUrl);
        }
    }));
});
</script>
@endpush

@section('content')

@include('landing.header')

<!-- Alpine.js Search Component -->
<div
    x-data="searchPets(@js($initialFilters), @js($dogBreeds), @js($catBreeds), @js($coatColors), @js($tags))"
    x-init="initializeFromUrl()"
    class="bg-gray-100 dark:bg-gray-900 min-h-screen transition-colors"
>
    <!-- Main Container -->
    <div class="mx-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/3 py-6 px-4">

        <!-- Header -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 mb-4 transition-colors">
            <div class="text-center">
                <p class="text-base font-semibold leading-7 text-indigo-600 dark:text-indigo-400">Filtros</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-pink-600 dark:text-pink-500 sm:text-5xl">
                    Buscá con filtros
                </h1>
                <p class="mt-4 text-base leading-7 text-gray-600 dark:text-gray-300">
                    Buscá entre mascotas perdidas y encontradas en tránsito
                </p>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg transition-colors">

            <!-- Quick Filters Section (Always Visible) -->
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100 mb-4">Filtros Principales</h2>

                <!-- Post Type Selector -->
                @include('forms.search.partials._post-type-selector')

                <!-- Species Selector -->
                @include('forms.search.partials._species-selector')

                <!-- Gender -->
                @include('forms.search.partials._gender-selector')

                <!-- Location -->
                @include('forms.search.partials._location-selector')

                <!-- Radius -->
                @include('forms.search.partials._radius-selector')
            </div>

            <!-- Advanced Filters (Collapsible) -->
            <div class="px-6 py-4">
                <button
                    @click="advancedOpen = !advancedOpen"
                    type="button"
                    class="w-full flex items-center justify-between text-left text-lg font-semibold text-gray-800 dark:text-gray-100 hover:text-indigo-600 dark:hover:text-indigo-400 transition"
                >
                    <span>Filtros Avanzados</span>
                    <svg
                        class="w-5 h-5 transition-transform"
                        :class="{ 'rotate-180': advancedOpen }"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="advancedOpen" x-collapse>
                    <div class="mt-4 space-y-4">
                        <!-- Pet Name -->
                        @include('forms.search.partials._pet-name-input')

                        <!-- Breed -->
                        @include('forms.search.partials._breed-selector')

                        <!-- Age Range -->
                        @include('forms.search.partials._age-selector')

                        <!-- Size -->
                        @include('forms.search.partials._size-selector')

                        <!-- Coat -->
                        @include('forms.search.partials._coat-selector')

                        <!-- Tail -->
                        @include('forms.search.partials._tail-selector')

                        <!-- Collar -->
                        @include('forms.search.partials._collar-selector')

                        <!-- Tags -->
                        @include('forms.search.partials._tags-selector')

                        <!-- Date -->
                        @include('forms.search.partials._date-selector')

                        <!-- Extended Mode -->
                        @include('forms.search.partials._extended-mode-selector')
                    </div>
                </div>
            </div>

            <!-- Search and Reset Buttons -->
            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-900 rounded-b-lg space-y-3 transition-colors">
                <button
                    @click="performSearch()"
                    type="button"
                    class="w-full text-2xl font-bold bg-blue-600 dark:bg-blue-500 text-white py-4 rounded-md hover:bg-blue-700 dark:hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:ring-offset-2 dark:focus:ring-offset-gray-900 transition disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="loading"
                >
                    <span x-show="!loading">Buscar Mascotas</span>
                    <span x-show="loading">
                        <svg class="animate-spin inline h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        Buscando...
                    </span>
                </button>

                <button
                    @click="resetForm()"
                    type="button"
                    class="w-full text-sm font-medium bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 py-2 rounded-md hover:bg-gray-300 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:focus:ring-gray-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900 transition"
                >
                    Limpiar Búsqueda
                </button>
            </div>
        </div>
    </div>

    <!-- Results Section (Full Width) -->
    @include('forms.search.partials._results-section')
</div>

@endsection

@push('scripts')
<script @cspNonce src="https://maps.googleapis.com/maps/api/js?key={{ $apikey }}" defer></script>
<script @cspNonce src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
@endpush
