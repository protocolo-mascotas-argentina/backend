@extends('layouts.landing')

@section('title', 'Reubicar publicación de mascota')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<style @cspNonce>
    .is-invalid { border-color: #dc3545 !important; }
    .invalid-feedback {
        color: #dc3545;
        font-size: 0.875em;
        margin-top: 0.25rem;
    }
</style>
@endpush

@section('content')
@include('landing.header')

<form method="POST" action="{{ route('admin.pets.reposition') }}">
    @csrf

    <div class="max-w-xl mx-auto py-10">
        @include('_validation-errors')

        <div class="bg-white p-6 rounded shadow">
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Reubicar Publicación</h1>

            <input type="hidden" id="pet_id" name="pet_id" value="{{ $pet->id }}" />

            <div>Reubicar publicación de {{ $pet->name }}</div>
            <div>MMN {{ $pet->id }}</div>

            <div>Ubicación Original: <span class="font-mono">{{ $location->friendly_address }}</span></div>
            <div>Coordenadas Originales: <span class="font-mono">{{ $location->getCoordinatesString() }}</span></div>
{{--
            <x-input id="address" label="Dirección (opcional)" name="address" placeholder="Ej: Av. Siempreviva 742, Springfield" />
--}}

            <div class="grid grid-cols-2 gap-4">
                <x-input id="coordinates" label="Coordenadas" name="coordinates" default="{{ $coordinates }}" placeholder="latitud, longitud" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-input id="reason" label="Motivo" name="reason" default="" placeholder="" />
                <p class="text-sm text-gray-700">Indicar los motivos para el reposicionamiento.</p>
            </div>

            <div id="map" class="h-96 mt-4 rounded border border-gray-300"></div>

            <button type="submit" class="mt-6 w-full py-3 px-4 bg-indigo-600 text-white font-semibold rounded hover:bg-indigo-500 transition">
                Reubicar
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script @cspNonce src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof L === 'undefined') {
        console.error('Leaflet failed to load.');
        return;
    }

    const coordsInput = document.getElementById('coordinates');
    let [defaultLat, defaultLng] = coordsInput.value.split(',').map(c => parseFloat(c.trim()));
    defaultLat = isNaN(defaultLat) ? -34.6037 : defaultLat;
    defaultLng = isNaN(defaultLng) ? -58.3816 : defaultLng;

    const map = L.map('map').setView([defaultLat, defaultLng], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

    function updateCoords(lat, lng) {
        coordsInput.value = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
    }

    marker.on('dragend', () => {
        const { lat, lng } = marker.getLatLng();
        updateCoords(lat, lng);
    });

    coordsInput.addEventListener('change', () => {
        const [lat, lng] = coordsInput.value.split(',').map(v => parseFloat(v.trim()));
        if (!isNaN(lat) && !isNaN(lng)) {
            marker.setLatLng([lat, lng]);
            map.setView([lat, lng], 13);
        }
    });
});
</script>
@endpush
