@props(['lat', 'lng', 'radiusKm', 'apiKey'])

<div class="rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-700">
    <div id="local-network-map" style="width: 100%; height: 360px; background-color: #e5e7eb;"></div>
</div>

@if ($apiKey)
    <script @cspNonce src="https://maps.googleapis.com/maps/api/js?key={{ $apiKey }}" defer></script>
    <script @cspNonce>
        (function () {
            function initLocalNetworkMap() {
                if (typeof google === 'undefined' || !google.maps) {
                    setTimeout(initLocalNetworkMap, 120);
                    return;
                }

                const target = document.getElementById('local-network-map');
                if (!target) {
                    return;
                }

                const center = { lat: {{ $lat }}, lng: {{ $lng }} };
                const radiusMeters = {{ (int) $radiusKm }} * 1000;

                const map = new google.maps.Map(target, {
                    center: center,
                    zoom: 12,
                    disableDefaultUI: true,
                    zoomControl: true,
                    styles: [
                        { "featureType": "poi", "stylers": [{ "visibility": "off" }] },
                        { "featureType": "transit", "stylers": [{ "visibility": "off" }] }
                    ]
                });

                const circle = new google.maps.Circle({
                    map: map,
                    center: center,
                    radius: radiusMeters,
                    strokeColor: '#16a34a',
                    strokeOpacity: 0.8,
                    strokeWeight: 2,
                    fillColor: '#16a34a',
                    fillOpacity: 0.12
                });

                map.fitBounds(circle.getBounds());
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initLocalNetworkMap);
            } else {
                initLocalNetworkMap();
            }
        })();
    </script>
@else
    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
        Zona aproximada: centro en {{ number_format($lat, 4) }}, {{ number_format($lng, 4) }} · radio {{ $radiusKm }} km.
    </p>
@endif
