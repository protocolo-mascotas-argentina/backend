@props(['apiKey', 'coordinates'])

@include('_google-maps-script', ['apiKey' => $apiKey])

<div class="mt-4">
    <div class="rounded rounded-2xl" id="map" style="width: 100%; height: 400px;"></div>
</div>

@push('scripts')
<script @cspNonce>
    (function () {
        function init() {
            if (typeof google === 'undefined' || !google.maps) {
                setTimeout(init, 100);
                return;
            }

            const target = document.getElementById('map');
            if (!target) {
                return;
            }

            const center = @json($coordinates);

            const map = new google.maps.Map(target, {
                zoom: 13,
                center: center,
                styles: [
                    { "featureType": "poi", "stylers": [{ "visibility": "off" }] },
                    { "featureType": "transit", "stylers": [{ "visibility": "off" }] },
                    { "featureType": "road", "stylers": [{ "visibility": "simplified" }] },
                    { "featureType": "landscape", "stylers": [{ "visibility": "simplified" }] },
                    { "featureType": "administrative", "stylers": [{ "visibility": "simplified" }] }
                ]
            });

            new google.maps.Marker({
                position: center,
                map: map,
                title: 'Pin'
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
</script>
@endpush
