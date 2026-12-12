@extends('layouts.admin')

@section('title', 'Nueva Red Local')

@if ($mapApiKey)
    @include('_google-maps-script', ['apiKey' => $mapApiKey])
@endif

@section('content')
    <div class="max-w-3xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Nueva Red Local</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                Definí la zona de colaboración. Luego vas a poder buscar e invitar integrantes.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-lg bg-red-100 dark:bg-red-900 px-4 py-3 text-red-800 dark:text-red-100">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-local-network.about class="mb-6" title="Sobre las Redes Locales" />

        <form method="POST" action="{{ route('admin.local-networks.store') }}"
            class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 space-y-5"
            x-data="localNetworkPreview({
                candidatesUrl: '{{ route('admin.local-networks.candidates') }}',
                mapApiKey: @js($mapApiKey),
                lat: '{{ old('center_lat') }}',
                lng: '{{ old('center_lng') }}',
                radius: '{{ old('radius_km', 5) }}',
            })">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Nombre</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Descripción</label>
                <textarea name="description" rows="4"
                    placeholder="Contá el propósito de esta red y cómo va a trabajar: a qué casos apunta, en qué zona, qué tipo de ayuda se busca coordinar (rastrillajes o caminatas solidarias de búsqueda conjunta, carteles, difusión) y cómo se suman los vecinos."
                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">{{ old('description') }}</textarea>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Se muestra a las personas invitadas junto con la explicación general de cómo funcionan las Redes Locales.
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Zona (barrio / localidad)</label>
                <input type="text" name="area_label" value="{{ old('area_label') }}"
                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Latitud del centro</label>
                    <input type="number" step="any" name="center_lat" x-model="lat" required
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Longitud del centro</label>
                    <input type="number" step="any" name="center_lng" x-model="lng" required
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Radio (km)</label>
                    <input type="number" name="radius_km" x-model="radius" min="1" max="100" required
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                </div>
            </div>

            <div class="space-y-3 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <div>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Seleccionar centro en el mapa</p>
                    @if ($mapApiKey)
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Hacé click en el mapa para elegir la latitud y longitud, o arrastrá el marcador. También podés seguir editando los valores manualmente.
                        </p>
                    @else
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            El mapa no está disponible en este entorno. Podés cargar la latitud y longitud manualmente.
                        </p>
                    @endif
                </div>

                @if ($mapApiKey)
                    <div id="local-network-create-map" class="h-80 w-full rounded-lg bg-gray-100 dark:bg-gray-700"></div>
                @endif
            </div>

            <div class="rounded-lg border border-dashed border-gray-300 dark:border-gray-600 p-4">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Previsualizar candidatos en la zona</p>
                    <button type="button" @click="fetchCandidates()"
                        :disabled="!lat || !lng || !radius"
                        class="text-sm text-green-600 hover:text-green-700 disabled:opacity-50">
                        Buscar
                    </button>
                </div>

                <template x-if="searched">
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                        <span x-show="loading">Buscando…</span>
                        <span x-show="!loading" x-text="candidates.length + ' vecino(s) con casos activos dentro del radio, ' + candidates.filter(c => c.wants_search_walks).length + ' quieren caminatas solidarias.'"></span>
                    </p>
                </template>

                <div class="mt-3 space-y-1 max-h-56 overflow-y-auto" x-show="!loading && candidates.length > 0">
                    <template x-for="candidate in candidates" :key="candidate.user_id">
                        <div class="text-sm text-gray-600 dark:text-gray-300">
                            <span class="font-medium text-gray-900 dark:text-white" x-text="candidate.name || candidate.email"></span>
                            · <span x-text="candidate.posts.length + ' caso(s)'"></span>
                            <span x-show="candidate.wants_search_walks" class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">🚶 quiere caminatas</span>
                        </div>
                    </template>
                </div>

                <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">
                    Es sólo una vista previa. Vas a poder seleccionar e invitar después de crear la red.
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">ID caso principal (opcional)</label>
                <input type="number" name="primary_lost_pet_id" value="{{ old('primary_lost_pet_id') }}"
                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">ID de la publicación de mascota perdida que origina esta red.</p>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('admin.local-networks.index') }}"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200">Cancelar</a>
                <button type="submit"
                    class="dui-btn dui-btn-success dui-btn-sm">
                    Crear Red Local
                </button>
            </div>
        </form>
    </div>

    <script @cspNonce>
        function localNetworkPreview(config) {
            return {
                lat: config.lat,
                lng: config.lng,
                radius: config.radius,
                map: null,
                marker: null,
                circle: null,
                syncingFromMap: false,
                loading: false,
                searched: false,
                candidates: [],
                init() {
                    if (!config.mapApiKey) {
                        return;
                    }

                    this.waitForGoogleMaps(() => {
                        this.initMap();
                    });

                    this.$watch('lat', () => {
                        this.syncMapFromInputs();
                    });

                    this.$watch('lng', () => {
                        this.syncMapFromInputs();
                    });

                    this.$watch('radius', () => {
                        this.syncRadius();
                    });
                },
                waitForGoogleMaps(callback) {
                    if (window.google && window.google.maps) {
                        callback();
                        return;
                    }

                    setTimeout(() => {
                        this.waitForGoogleMaps(callback);
                    }, 120);
                },
                initMap() {
                    const target = document.getElementById('local-network-create-map');
                    if (!target || this.map) {
                        return;
                    }

                    const center = this.currentCoordinates() ?? { lat: -34.6037, lng: -58.3816 };

                    this.map = new google.maps.Map(target, {
                        center: center,
                        zoom: this.currentCoordinates() ? 12 : 10,
                        mapTypeControl: false,
                        streetViewControl: false,
                        fullscreenControl: true,
                    });

                    this.marker = new google.maps.Marker({
                        position: center,
                        map: this.map,
                        draggable: true,
                    });

                    this.circle = new google.maps.Circle({
                        map: this.map,
                        center: center,
                        radius: this.radiusInMeters(),
                        strokeColor: '#16a34a',
                        strokeOpacity: 0.8,
                        strokeWeight: 2,
                        fillColor: '#16a34a',
                        fillOpacity: 0.12,
                    });

                    this.marker.addListener('dragend', () => {
                        this.updateCoordinatesFromMap(this.marker.getPosition());
                    });

                    this.map.addListener('click', (event) => {
                        this.updateCoordinatesFromMap(event.latLng);
                    });

                    this.syncRadius();
                },
                currentCoordinates() {
                    const lat = Number.parseFloat(this.lat);
                    const lng = Number.parseFloat(this.lng);

                    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                        return null;
                    }

                    return { lat, lng };
                },
                radiusInMeters() {
                    const radius = Number.parseFloat(this.radius);

                    if (!Number.isFinite(radius) || radius <= 0) {
                        return 1000;
                    }

                    return radius * 1000;
                },
                updateCoordinatesFromMap(latLng) {
                    const lat = typeof latLng.lat === 'function' ? latLng.lat() : latLng.lat;
                    const lng = typeof latLng.lng === 'function' ? latLng.lng() : latLng.lng;

                    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                        return;
                    }

                    this.syncingFromMap = true;
                    this.lat = lat.toFixed(7);
                    this.lng = lng.toFixed(7);
                    this.syncingFromMap = false;

                    this.syncMapFromInputs();
                },
                syncMapFromInputs() {
                    if (!this.map || !this.marker || !this.circle || this.syncingFromMap) {
                        return;
                    }

                    const coordinates = this.currentCoordinates();
                    if (!coordinates) {
                        return;
                    }

                    this.marker.setPosition(coordinates);
                    this.circle.setCenter(coordinates);
                    this.map.panTo(coordinates);
                },
                syncRadius() {
                    if (!this.circle) {
                        return;
                    }

                    this.circle.setRadius(this.radiusInMeters());
                },
                async fetchCandidates() {
                    if (!this.lat || !this.lng || !this.radius) {
                        return;
                    }
                    this.loading = true;
                    this.searched = true;
                    try {
                        const url = new URL(config.candidatesUrl, window.location.origin);
                        url.searchParams.set('lat', this.lat);
                        url.searchParams.set('lng', this.lng);
                        url.searchParams.set('radius_km', this.radius);
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        this.candidates = data.candidates || [];
                    } catch (e) {
                        this.candidates = [];
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }
    </script>
@endsection
