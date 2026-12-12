@if(count($markers) > 0)
<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex items-center mb-4">
        <svg class="w-6 h-6 text-indigo-600 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
        </svg>
        <h3 class="text-xl font-bold text-gray-900">Avistamientos Rápidos Vinculados</h3>
    </div>

    <p class="text-sm text-gray-600 mb-4">
        Se {{ count($markers) === 1 ? 'registró' : 'registraron' }} <span class="font-semibold">{{ count($markers) }}</span> {{ count($markers) === 1 ? 'avistamiento' : 'avistamientos' }} de esta mascota.
        Los marcadores en el mapa muestran las ubicaciones reportadas.
    </p>

    @include('_google-maps-script', ['apiKey' => $apiKey])

    <div id="quick-sightseeings-map" class="w-full h-96 rounded-lg border-2 border-gray-200"></div>

    @push('scripts')
    <script @cspNonce>
        (function() {
            // Wait for Google Maps API to load
            function initQuickSightseeingsMap() {
                if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
                    setTimeout(initQuickSightseeingsMap, 100);
                    return;
                }

                const markers = @json($markers);
                const center = @json($center);

                if (!center || markers.length === 0) {
                    return;
                }

                // Create map
                const map = new google.maps.Map(document.getElementById('quick-sightseeings-map'), {
                    zoom: markers.length === 1 ? 15 : 13,
                    center: center,
                    mapTypeControl: true,
                    streetViewControl: false,
                    fullscreenControl: true,
                    styles: [
                        {
                            featureType: "poi",
                            stylers: [{ visibility: "off" }]
                        },
                        {
                            featureType: "transit",
                            stylers: [{ visibility: "off" }]
                        }
                    ]
                });

                // Create bounds for auto-zoom
                const bounds = new google.maps.LatLngBounds();

                // Create info window (reuse for all markers)
                const infoWindow = new google.maps.InfoWindow();

                // Add markers
                markers.forEach((markerData, index) => {
                    const position = { lat: markerData.lat, lng: markerData.lng };

                    // Custom marker icon (numbered)
                    const marker = new google.maps.Marker({
                        position: position,
                        map: map,
                        title: markerData.title,
                        label: {
                            text: String(index + 1),
                            color: 'white',
                            fontSize: '14px',
                            fontWeight: 'bold'
                        },
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 15,
                            fillColor: '#4F46E5',
                            fillOpacity: 0.9,
                            strokeColor: '#ffffff',
                            strokeWeight: 2,
                        }
                    });

                    // Add to bounds
                    bounds.extend(position);

                    // Create info window content
                    const contentString = `
                        <div class="p-2" style="max-width: 250px;">
                            <h4 class="font-bold text-gray-900 mb-2">Avistamiento #${index + 1}</h4>
                            <div class="text-sm text-gray-700 space-y-1">
                                <p><strong>Fecha:</strong> ${markerData.title}</p>
                                ${markerData.description ? `<p><strong>Descripción:</strong> ${markerData.description}</p>` : ''}
                                ${markerData.location ? `<p><strong>Ubicación:</strong> ${markerData.location}</p>` : ''}
                                ${markerData.accuracy ? `<p class="text-xs text-gray-500">Precisión GPS: ${markerData.accuracy}m</p>` : ''}
                            </div>
                        </div>
                    `;

                    // Add click listener to show info window
                    marker.addListener('click', () => {
                        infoWindow.setContent(contentString);
                        infoWindow.open(map, marker);
                    });

                    // Show info window for first marker by default
                    if (index === 0) {
                        infoWindow.setContent(contentString);
                        infoWindow.open(map, marker);
                    }
                });

                // Fit map to show all markers if there's more than one
                if (markers.length > 1) {
                    map.fitBounds(bounds);

                    // Add some padding to the bounds
                    google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                        const currentZoom = map.getZoom();
                        if (currentZoom > 15) {
                            map.setZoom(15);
                        }
                    });
                }
            }

            // Initialize when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initQuickSightseeingsMap);
            } else {
                initQuickSightseeingsMap();
            }
        })();
    </script>
    @endpush
</div>
@endif
