@extends('layouts.admin')

@section('title', 'Agregar avistamiento')

@push('head')
<style @cspNonce>
    .is-invalid { border-color: #dc3545 !important; }
    .invalid-feedback { color: #dc3545; font-size: 0.875em; margin-top: 0.25rem; }
    #sighting-map { height: 420px; width: 100%; border-radius: 0.5rem; }
    .pac-container { z-index: 9999; }
</style>
@endpush

@section('content')
<div class="min-h-screen bg-gray-100 dark:bg-gray-900 py-8">
    <div class="max-w-3xl mx-auto px-4">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6">
            <div class="mb-6">
                <a href="{{ route('admin.pets.edit', $pet) }}" class="text-sm text-indigo-600 hover:text-indigo-800">&larr; Volver a la ficha</a>
                <h1 class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">Agregar avistamiento</h1>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Mascota: <strong>{{ $pet->name ?? '#'.$pet->id }}</strong>
                    &middot; Post de perdido #{{ $lostPet->id }}
                </p>
            </div>

            @include('_validation-errors')

            <form method="POST" action="{{ route('admin.pets.sightseeing.store', $pet) }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div>
                    <label for="manual_location_input" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ubicación aproximada (búsqueda)</label>
                    <input type="text" id="manual_location_input" name="manual_location"
                           value="{{ old('manual_location') }}"
                           placeholder="Ej: Av. Corrientes 1234, CABA"
                           autocomplete="off"
                           class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <p class="mt-1 text-xs text-gray-500">Buscá una calle o lugar para posicionar el mapa, después arrastrá el marcador para precisar.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Punto exacto en el mapa <span class="text-red-500">*</span></label>
                    <div id="sighting-map" class="mt-1"></div>
                    <p class="mt-1 text-xs text-gray-500">
                        Lat: <span id="lat-display">—</span> &middot; Lng: <span id="lng-display">—</span>
                    </p>
                    <input type="hidden" name="gps_latitude" id="gps_latitude" value="{{ old('gps_latitude') }}">
                    <input type="hidden" name="gps_longitude" id="gps_longitude" value="{{ old('gps_longitude') }}">
                </div>

                <div>
                    <label for="seen_at" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha y hora del avistamiento <span class="text-red-500">*</span></label>
                    <input type="datetime-local" id="seen_at" name="seen_at"
                           value="{{ old('seen_at', now()->format('Y-m-d\TH:i')) }}"
                           max="{{ now()->format('Y-m-d\TH:i') }}"
                           required
                           class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Relato breve (opcional)</label>
                    <textarea id="description" name="description" rows="3" maxlength="1000"
                              class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                              placeholder="Detalles sobre cómo lo vieron, en qué dirección iba, etc.">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="photo" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Foto (opcional)</label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-gray-200 dark:border-gray-700">
                    <a href="{{ route('admin.pets.edit', $pet) }}" class="text-sm text-gray-600 hover:text-gray-800">Cancelar</a>
                    <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">
                        Guardar avistamiento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('_google-maps-script', ['apiKey' => $googleMapsApiKey])

<script @cspNonce>
    (function () {
        const DEFAULT_LAT = Number({{ $lostPet->location?->lat ?? -34.6037 }});
        const DEFAULT_LNG = Number({{ $lostPet->location?->lng ?? -58.3816 }});
        const MAPS_KEY = @json($googleMapsApiKey);

        function readNumber(el) {
            const n = parseFloat(el.value);
            return Number.isFinite(n) ? n : null;
        }

        function ensureMapsLoaded(callback) {
            if (window.google && window.google.maps) {
                callback();
                return;
            }

            if (window.__mmMapsLoaderPromise) {
                window.__mmMapsLoaderPromise.then(callback);
                return;
            }

            window.__mmMapsLoaderPromise = new Promise(function (resolve) {
                const existing = document.querySelector('script[src*="maps.googleapis.com/maps/api/js"]');
                if (existing) {
                    const wait = function () {
                        if (window.google && window.google.maps) {
                            resolve();
                        } else {
                            setTimeout(wait, 100);
                        }
                    };
                    wait();
                    return;
                }

                const script = document.createElement('script');
                script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(MAPS_KEY) + '&libraries=places&loading=async';
                script.async = true;
                script.defer = true;
                script.onload = resolve;
                document.head.appendChild(script);
            });

            window.__mmMapsLoaderPromise.then(function () {
                if (window.google && window.google.maps && window.google.maps.places) {
                    callback();
                } else if (window.google && window.google.maps) {
                    google.maps.importLibrary('places').then(callback);
                }
            });
        }

        function init() {

            const latEl = document.getElementById('gps_latitude');
            const lngEl = document.getElementById('gps_longitude');
            const latDisp = document.getElementById('lat-display');
            const lngDisp = document.getElementById('lng-display');

            const oldLat = readNumber(latEl);
            const oldLng = readNumber(lngEl);

            const start = {
                lat: oldLat ?? DEFAULT_LAT,
                lng: oldLng ?? DEFAULT_LNG,
            };

            if (!Number.isFinite(start.lat) || !Number.isFinite(start.lng)) {
                console.error('Sighting map: invalid coordinates', start);
                return;
            }

            const map = new google.maps.Map(document.getElementById('sighting-map'), {
                center: start,
                zoom: 15,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true,
            });

            const marker = new google.maps.Marker({
                position: start,
                map: map,
                draggable: true,
            });

            function updateCoords(latLng) {
                if (!latLng) {
                    return;
                }
                const lat = typeof latLng.lat === 'function' ? latLng.lat() : latLng.lat;
                const lng = typeof latLng.lng === 'function' ? latLng.lng() : latLng.lng;
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                    return;
                }
                latEl.value = lat.toFixed(7);
                lngEl.value = lng.toFixed(7);
                latDisp.textContent = lat.toFixed(6);
                lngDisp.textContent = lng.toFixed(6);
            }

            if (oldLat !== null && oldLng !== null) {
                updateCoords(start);
            }

            marker.addListener('dragend', function () {
                updateCoords(marker.getPosition());
            });

            map.addListener('click', function (e) {
                marker.setPosition(e.latLng);
                updateCoords(e.latLng);
            });

            const input = document.getElementById('manual_location_input');
            if (input && google.maps.places && google.maps.places.Autocomplete) {
                const ac = new google.maps.places.Autocomplete(input, {
                    fields: ['geometry', 'formatted_address'],
                    componentRestrictions: { country: 'ar' },
                });
                ac.addListener('place_changed', function () {
                    const place = ac.getPlace();
                    if (place && place.geometry && place.geometry.location) {
                        const loc = place.geometry.location;
                        map.panTo(loc);
                        map.setZoom(17);
                        marker.setPosition(loc);
                        updateCoords(loc);
                    }
                });
            }
        }

        function start() {
            ensureMapsLoaded(init);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }
    })();
</script>
@endsection
