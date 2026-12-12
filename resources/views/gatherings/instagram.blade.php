@extends('layouts.admin')

@section('title', 'Instagram de Misión Mascota - ' . $gathering->name)

@section('content')
    @include('landing.header')

    @if ($mapsKey)
        @include('_google-maps-script', ['apiKey' => $mapsKey])
    @endif

    <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-8 sm:px-6 lg:px-8" data-gathering-instagram>
        <div>
            <a href="{{ route('gatherings.show', $gathering) }}" class="text-sm text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">← {{ $gathering->name }}</a>
            <h1 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">Colaborar con el Instagram de Misión Mascota</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                Cuando publiquemos un caso de su zona, podemos invitar a la cuenta de la agrupación como colaboradora:
                al aceptar la invitación desde Instagram, el post aparece también en su perfil y llega a más gente.
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-lg bg-green-50 p-4 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200">{{ session('success') }}</div>
        @endif

        @unless ($gathering->is_verified)
            <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-900/30 dark:text-amber-200" data-not-verified>
                Sólo invitamos a agrupaciones verificadas. Pueden dejarlo configurado y empieza a funcionar cuando el equipo verifique la agrupación.
            </div>
        @endunless

        @if ($gathering->instagram_paused_at)
            <div class="flex flex-col gap-3 rounded-lg bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-900/30 dark:text-amber-200" data-paused>
                <p>
                    Las invitaciones están pausadas desde el {{ $gathering->instagram_paused_at->format('d/m/Y') }}:
                    @if ($pausedForInvalidAccount)
                        Instagram no aceptó la cuenta {{ '@'.$gathering->instagram_handle }} como colaboradora. Revisen que exista y sea pública, o corrijan la cuenta abajo.
                    @else
                        las últimas invitaciones quedaron sin aceptar.
                    @endif
                </p>
                <form action="{{ route('gatherings.instagram.resume', $gathering) }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-md bg-amber-600 px-4 py-2 font-medium text-white hover:bg-amber-700">Reactivar las invitaciones</button>
                </form>
            </div>
        @endif

        <form action="{{ route('gatherings.instagram.update', $gathering) }}" method="POST"
              class="flex flex-col gap-6 rounded-lg bg-white p-6 shadow-md dark:bg-gray-800"
              x-data="gatheringInstagramArea({ hasMaps: @js(filled($mapsKey)), lat: @js(old('center_lat', $gathering->instagram_center_lat)), lng: @js(old('center_lng', $gathering->instagram_center_lng)), radius: @js((int) old('radius_km', $gathering->instagram_radius_km ?? 10)) })">
            @csrf
            @method('PUT')

            <label class="flex items-start gap-3">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $gathering->instagram_collab_opted_in_at !== null))
                       class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700">
                <span>
                    <span class="block font-medium text-gray-900 dark:text-white">Invítennos como colaboradores en Instagram</span>
                    <span class="block text-sm text-gray-600 dark:text-gray-400">Como mucho una invitación por día y cuatro por semana. Cada una se acepta o se ignora desde la app de Instagram.</span>
                </span>
            </label>

            <div>
                <label for="instagram_handle" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Cuenta de Instagram de la agrupación</label>
                <div class="flex items-center gap-1">
                    <span class="text-gray-500">@</span>
                    <input type="text" name="instagram_handle" id="instagram_handle" maxlength="60" autocomplete="off"
                           value="{{ old('instagram_handle', $gathering->instagram_handle) }}" placeholder="usuario"
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Tiene que ser una cuenta pública.</p>
                @if ($gathering->instagram_handle && $gathering->instagram_handle_checked_at && $gathering->instagram_handle_found !== true)
                    <p class="mt-1 text-sm text-amber-700 dark:text-amber-400" data-handle-warning>
                        No pudimos confirmar la cuenta {{ '@'.$gathering->instagram_handle }}. Si es una cuenta personal está bien; si no existe o es privada, Instagram no va a aceptar la invitación.
                    </p>
                @endif
                @error('instagram_handle')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-3">
                <div>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">¿Dónde difunden?</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Marquen el centro de la zona. Los casos que la agrupación toma en su panel se comparten aunque queden más lejos.</p>
                </div>

                <div x-show="mapsReady" x-cloak class="flex flex-col gap-3">
                    <input type="text" x-ref="search" autocomplete="off" placeholder="Buscá el barrio o la ciudad" aria-label="Buscar el lugar"
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                           @keydown.enter.prevent>
                    <div x-show="lat !== null" x-ref="map" class="h-64 w-full overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700"></div>
                    <p x-show="lat !== null" class="text-xs text-gray-500 dark:text-gray-400">Mové el pin para ajustar el centro.</p>
                </div>

                <div x-show="!mapsReady" class="grid grid-cols-2 gap-3">
                    <label class="text-sm text-gray-700 dark:text-gray-300">Latitud
                        <input type="number" step="any" x-model.number="lat" class="mt-1 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    </label>
                    <label class="text-sm text-gray-700 dark:text-gray-300">Longitud
                        <input type="number" step="any" x-model.number="lng" class="mt-1 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    </label>
                </div>

                <input type="hidden" name="center_lat" :value="lat ?? ''">
                <input type="hidden" name="center_lng" :value="lng ?? ''">

                <label for="radius_km" class="text-sm text-gray-700 dark:text-gray-300">Hasta
                    <select name="radius_km" id="radius_km" x-model.number="radius" @change="drawCircle()"
                            class="ml-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        @foreach ($radii as $radius)
                            <option value="{{ $radius }}">{{ $radius }} km</option>
                        @endforeach
                    </select>
                    alrededor del centro
                </label>

                @error('center_lat')
                    <p class="text-sm text-red-500">{{ $message }}</p>
                @enderror
                @error('radius_km')
                    <p class="text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <p class="text-xs text-gray-500 dark:text-gray-400">
                Si dejan de colaborar no les mandamos más invitaciones. Para quitarse de posts ya publicados, háganlo desde Instagram.
            </p>

            <div>
                <button type="submit" class="rounded-md bg-indigo-600 px-6 py-2 font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">Guardar</button>
            </div>
        </form>

        @if ($invitations->isNotEmpty())
            <div class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800" data-invitations>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Últimas invitaciones</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Aceptaron {{ $accepted }} · aceptan el {{ $acceptRate }}%</p>
                <ul class="mt-4 flex flex-col gap-2">
                    @foreach ($invitations as $invitation)
                        <li class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="text-gray-800 dark:text-gray-200">
                                {{ $invitation->instagramPost->pet->name ?: $invitation->instagramPost->pet->reference() }}
                                <span class="text-gray-500">· {{ $invitation->invited_at?->format('d/m/Y') ?? $invitation->created_at->format('d/m/Y') }}</span>
                            </span>
                            <span class="flex items-center gap-2">
                                <span class="text-gray-600 dark:text-gray-400">{{ $invitation->status->label() }}</span>
                                @if ($invitation->instagramPost->permalink)
                                    <a href="{{ $invitation->instagramPost->permalink }}" target="_blank" rel="noopener" class="text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">Ver post</a>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection

@pushonce('scripts')
<script @cspNonce>
/*
    The gathering's area: Places search and a draggable pin with the radius
    drawn around it. Without Maps, the two number fields are the picker.
*/
function gatheringInstagramArea({ hasMaps, lat, lng, radius }) {
    return {
        mapsReady: false,
        lat: lat === null || lat === '' ? null : Number(lat),
        lng: lng === null || lng === '' ? null : Number(lng),
        radius,
        map: null,
        marker: null,
        circle: null,

        init() {
            if (hasMaps) { this.waitForMaps(0); }
        },

        waitForMaps(tries) {
            if (window.google && window.google.maps && window.google.maps.places) {
                this.mapsReady = true;
                this.$nextTick(() => this.setUp());
                return;
            }
            if (tries < 50) { setTimeout(() => this.waitForMaps(tries + 1), 200); }
        },

        setUp() {
            const search = new google.maps.places.Autocomplete(this.$refs.search, {
                componentRestrictions: { country: 'ar' },
                fields: ['geometry'],
            });
            search.addListener('place_changed', () => {
                const place = search.getPlace();
                if (!place.geometry) { return; }
                this.drop(place.geometry.location.lat(), place.geometry.location.lng());
            });
            if (this.lat !== null) { this.drop(this.lat, this.lng); }
        },

        drop(lat, lng) {
            this.lat = Math.round(lat * 1e7) / 1e7;
            this.lng = Math.round(lng * 1e7) / 1e7;
            const position = { lat: this.lat, lng: this.lng };

            this.$nextTick(() => {
                if (this.map === null) {
                    this.map = new google.maps.Map(this.$refs.map, {
                        center: position,
                        zoom: 11,
                        disableDefaultUI: true,
                        zoomControl: true,
                        gestureHandling: 'cooperative',
                    });
                    this.marker = new google.maps.Marker({ position, map: this.map, draggable: true });
                    this.marker.addListener('dragend', (event) => {
                        this.lat = Math.round(event.latLng.lat() * 1e7) / 1e7;
                        this.lng = Math.round(event.latLng.lng() * 1e7) / 1e7;
                        this.drawCircle();
                    });
                } else {
                    this.map.panTo(position);
                    this.marker.setPosition(position);
                }
                this.drawCircle();
            });
        },

        drawCircle() {
            if (this.map === null || this.lat === null) { return; }
            const center = { lat: this.lat, lng: this.lng };
            if (this.circle === null) {
                this.circle = new google.maps.Circle({ map: this.map, strokeColor: '#4f46e5', strokeWeight: 1, fillColor: '#6366f1', fillOpacity: 0.12 });
            }
            this.circle.setCenter(center);
            this.circle.setRadius(this.radius * 1000);
            this.map.fitBounds(this.circle.getBounds());
        },
    };
}
</script>
@endpushonce
