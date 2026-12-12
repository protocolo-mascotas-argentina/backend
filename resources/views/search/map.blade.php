@extends('layouts.landing')

@section('title', 'Mapa de caninos perdidos y encontrados')

@push('scripts')
    <script @cspNonce src="https://maps.googleapis.com/maps/api/js?key={{ $apikey }}&callback=initMap" defer></script>
@endpush

@section('content')

    @include('landing.header')

    <div id="map" class="h-screen"></div>

    <script @cspNonce>

        let existingPositions = new Map();

        function positionWithOffset(position) {
            const key = `${position.lat.toFixed(5)}_${position.lng.toFixed(5)}`;
            let count = existingPositions.get(key) || 0;
            existingPositions.set(key, count + 1);

            // Adjust the position slightly for each overlapping marker
            const offset = count * 0.0001; // Adjust this value as needed
            return {
                lat: position.lat + offset,
                lng: position.lng + offset
            };
        }

        function getPinUrl(status) {
            switch(status) {
                case 'lost':
                    return 'https://maps.google.com/mapfiles/ms/icons/red.png';
                case 'found':
                    return 'https://maps.google.com/mapfiles/ms/icons/green.png';
                case 'seen':
                    return 'https://maps.google.com/mapfiles/ms/icons/blue.png';
                case 'reunited':
                    return 'https://maps.google.com/mapfiles/ms/icons/pink.png';
                default:
                    return 'https://maps.google.com/mapfiles/ms/icons/yellow.png';
            }
        }

        function getVisitedPinUrl(status) {
            switch(status) {
                case 'lost':
                    return 'https://maps.google.com/mapfiles/ms/icons/red-dot.png';
                case 'found':
                    return 'https://maps.google.com/mapfiles/ms/icons/green-dot.png';
                case 'seen':
                    return 'https://maps.google.com/mapfiles/ms/icons/blue-dot.png';
                case 'reunited':
                    return 'https://maps.google.com/mapfiles/ms/icons/pink-dot.png';
                default:
                    return 'https://maps.google.com/mapfiles/ms/icons/yellow-dot.png';
            }
        }

        const viewCenter = @json($viewCenter);

        window.initMap = function() {
            const map = new google.maps.Map(document.getElementById('map'), {
                zoom: 10,
                center: viewCenter,
                styles: [
                    {
                        "featureType": "poi",
                        "stylers": [{"visibility": "off"}]  // Hide points of interest
                    },
                    {
                        "featureType": "transit",
                        "stylers": [{"visibility": "off"}]  // Hide transit lines and stations
                    },
                    {
                        "featureType": "road",
                        "stylers": [{"visibility": "simplified"}]  // Simplify roads
                    },
                    {
                        "featureType": "landscape",
                        "stylers": [{"visibility": "simplified"}]  // Simplify natural land formations
                    },
                    {
                        "featureType": "administrative",
                        "stylers": [{"visibility": "simplified"}]  // Simplify administrative areas
                    }
                ]
            });

            const pets = @json($pets);

            pets.forEach(pet => {
                let position = positionWithOffset({ lat: parseFloat(pet.latitude), lng: parseFloat(pet.longitude) });

                const marker = new google.maps.Marker({
                    position: position,
                    map: map,
                    icon: {
                        url: getPinUrl(pet.status),
                        scaledSize: new google.maps.Size(40, 40)
                    },
                    title: pet.name
                });

                const infowindow = new google.maps.InfoWindow({
                    content: `<div>
                        <h3 class="text-xl font-bold">${pet.name}</h3><p>${pet.details}</p>
                        <a href="${pet.link}" class="text-xl font-bold">Ver Ficha</a>
                        <img src="${pet.thumbnail}" class="aspect-[1/1] w-64 rounded-2xl bg-gray-100 object-contain sm:aspect-[1/1] lg:aspect-[1/1]">
                    </div>`
                });

                marker.addListener('click', function() {
                    infowindow.open(map, marker);

                    marker.setIcon({
                        url: getVisitedPinUrl(pet.status),
                        scaledSize: new google.maps.Size(40, 40) // Adjust size as needed
                    });
                });
            });
        };
    </script>

@endsection
