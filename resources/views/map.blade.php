@extends('layouts.landing')

@section('title', 'Mapa de caninos perdidos y encontrados')

@push('scripts')
    <script @cspNonce src="https://unpkg.com/@googlemaps/markerclusterer/dist/index.min.js" defer></script>
    <script @cspNonce src="https://maps.googleapis.com/maps/api/js?key={{ $apikey }}&callback=initMap" defer></script>
@endpush

@section('content')

    @include('landing.header')

    {{-- Phones: map above, filters as a bottom sheet in the flow (never covers the map attribution).
         57px / 0 = the sticky landing header height at each breakpoint. --}}
    <div class="relative flex h-[calc(100dvh-57px)] w-full flex-col sm:block sm:h-screen">
        <div class="relative min-h-0 flex-1 sm:h-full">
            <div id="map" class="h-full w-full"></div>

            {{-- Locate me --}}
            <button id="map-locate" type="button" title="Mi ubicación"
                    class="absolute bottom-28 right-2.5 z-10 flex h-10 w-10 items-center justify-center rounded-lg bg-white shadow-md ring-1 ring-black/10 transition hover:bg-gray-50 dark:bg-gray-800 dark:ring-white/10 dark:hover:bg-gray-700">
                <svg class="h-6 w-6 text-gray-700 dark:text-gray-200" xmlns="http://www.w3.org/2000/svg" fill="none"
                     viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13.5V3m0 18v-4.5M3 12h4.5M16.5 12H21"/>
                    <circle cx="12" cy="12" r="2.5" fill="currentColor" stroke="none"/>
                </svg>
            </button>

            {{-- Truncation notice --}}
            <div id="map-truncated"
                 class="pointer-events-none absolute bottom-16 left-1/2 z-10 hidden -translate-x-1/2 items-center gap-2 rounded-full bg-amber-500/95 px-4 py-2 text-sm font-medium text-white shadow-lg">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                </svg>
                <span>Mostrando las más recientes. Acercá el mapa para ver más.</span>
            </div>

            {{-- Loading pill --}}
            <div id="map-loading"
                 class="pointer-events-none absolute bottom-4 left-1/2 z-10 hidden -translate-x-1/2 items-center gap-2 rounded-full bg-gray-900/85 px-4 py-2 text-sm font-medium text-white shadow-lg">
                <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                </svg>
                <span>Cargando mascotas…</span>
            </div>
        </div>

        {{-- Filter + legend panel --}}
        <div class="z-10 flex-none sm:pointer-events-none sm:absolute sm:left-3 sm:top-3 sm:flex sm:max-w-[calc(100%-1.5rem)] sm:flex-col">
            <div id="map-panel"
                 class="pointer-events-auto w-full rounded-t-2xl bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_16px_rgba(0,0,0,0.12)] ring-1 ring-black/5 backdrop-blur dark:bg-gray-800/95 dark:ring-white/10 sm:w-64 sm:max-w-full sm:rounded-2xl sm:pb-0 sm:shadow-xl">
                <button id="map-panel-toggle" type="button" aria-expanded="true" aria-controls="map-panel-body"
                        class="relative flex w-full items-center gap-2 rounded-2xl px-3 pb-2.5 pt-4 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 sm:py-2.5">
                    <span class="absolute left-1/2 top-1.5 h-1 w-10 -translate-x-1/2 rounded-full bg-gray-300 dark:bg-gray-600 sm:hidden" aria-hidden="true"></span>
                    <svg class="h-4 w-4 shrink-0 text-gray-500 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none"
                         viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z"/>
                    </svg>
                    <h2 class="flex-1 text-sm font-bold text-gray-900 dark:text-gray-100">Mascotas en el mapa</h2>
                    <span id="map-filters-dot" class="hidden h-2 w-2 rounded-full bg-amber-500" title="Hay filtros activos"></span>
                    <span id="map-total"
                          class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-bold text-indigo-700 dark:bg-indigo-900 dark:text-indigo-200">0</span>
                    <svg id="map-panel-chevron" class="h-4 w-4 shrink-0 text-gray-500 transition-transform dark:text-gray-400"
                         xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                    </svg>
                    <span class="sr-only">Mostrar u ocultar filtros</span>
                </button>
                <div id="map-panel-body" class="max-h-[50dvh] overflow-y-auto overscroll-contain px-3 pb-3 sm:max-h-none sm:overflow-visible">
                    <div id="map-species" class="mb-2 flex gap-2"></div>
                    <ul id="map-legend" class="flex flex-col gap-1"></ul>
                    <div class="mt-2 border-t border-gray-200 pt-2 dark:border-gray-700">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-1.5 py-1 hover:bg-gray-100 dark:hover:bg-gray-700">
                            <input id="map-matches-toggle" type="checkbox"
                                   class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <svg id="map-matches-icon" class="h-4 w-4 text-indigo-500" xmlns="http://www.w3.org/2000/svg" fill="none"
                                 viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <circle cx="5.5" cy="18.5" r="2.5"/>
                                <circle cx="18.5" cy="5.5" r="2.5"/>
                                <path stroke-linecap="round" stroke-dasharray="2 3" d="M7.5 16.5l9-9"/>
                            </svg>
                            <span class="flex-1 text-sm text-gray-700 dark:text-gray-200">Similitudes</span>
                            <span id="map-matches-count"
                                  class="hidden text-xs font-semibold text-gray-500 dark:text-gray-400"></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script @cspNonce>
        const STATUSES = {
            lost:     { color: '#dc2626', label: 'Extraviadas' },
            found:    { color: '#059669', label: 'En Tránsito' },
            seen:     { color: '#2563eb', label: 'Avistadas' },
            reunited: { color: '#db2777', label: 'Reencontradas' },
            unknown:  { color: '#ca8a04', label: 'Otras' },
        };

        // `pin` is the emoji shown inside the pin's white disc (via the marker label);
        // `emoji` is the prefix used in the infowindow title (empty = no prefix).
        const SPECIES = {
            dog:     { label: 'Perros', emoji: '🐶', pin: '🐶' },
            cat:     { label: 'Gatos',  emoji: '🐱', pin: '🐱' },
            unknown: { label: 'Otras',  emoji: '',   pin: '🐾' },
        };

        let map;
        const allMarkers = [];
        const existingMarkers = {};
        const existingPositions = new Map();
        const statusFilters = { lost: true, found: true, seen: true, reunited: true, unknown: true };
        const speciesFilters = { dog: true, cat: true, unknown: true };
        let clusterer;

        function statusKey(status) {
            return STATUSES[status] ? status : 'unknown';
        }

        function speciesKey(species) {
            return SPECIES[species] ? species : 'unknown';
        }

        function pinUrl(status, visited = false) {
            const color = STATUSES[statusKey(status)].color;
            const opacity = visited ? 0.55 : 1;
            const svg =
                `<svg xmlns="http://www.w3.org/2000/svg" width="40" height="54" viewBox="0 0 40 54">` +
                `<path d="M20 0C9 0 0 9 0 20c0 14 20 34 20 34s20-20 20-34C40 9 31 0 20 0z" fill="${color}" fill-opacity="${opacity}"/>` +
                `<circle cx="20" cy="20" r="13" fill="#fff"/></svg>`;
            return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
        }

        function markerIcon(status, visited = false) {
            return {
                url: pinUrl(status, visited),
                scaledSize: new google.maps.Size(40, 54),
                anchor: new google.maps.Point(20, 54),
                labelOrigin: new google.maps.Point(20, 20),
            };
        }

        function markerLabel(species) {
            return {
                text: SPECIES[speciesKey(species)].pin,
                fontSize: '18px',
            };
        }

        const STATUS_CHIPS = {
            lost:     { title: 'Extraviada',   hint: 'Su familia la está buscando' },
            found:    { title: 'En Tránsito', hint: 'Está retenida, se busca a su familia' },
            seen:     { title: 'Avistada',     hint: 'Está en la calle, se busca familia o tránsito' },
            reunited: { title: 'Reencontrada', hint: 'Volvió con su familia' },
            unknown:  { title: 'Sin estado',   hint: '' },
        };

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function getInfoWindow(pet) {
            const status = statusKey(pet.status);
            const { color } = STATUSES[status];
            const { title, hint } = STATUS_CHIPS[status];
            const emoji = SPECIES[speciesKey(pet.species)].emoji;
            const name = escapeHtml(pet.name || '(NN)');
            const photo = escapeHtml(pet.thumbnail || '/storage/site/sin-foto.jpg');
            return `<div id="map-pet-card" class="w-64 max-w-full text-gray-900">
                  <div class="relative">
                    <img class="h-40 w-full rounded-lg bg-gray-100 object-cover" src="${photo}" alt="Foto de ${name}" loading="lazy">
                    <span class="absolute left-2 top-2 rounded-full px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide text-white shadow" style="background:${color}">${title}</span>
                  </div>
                  <h3 class="mt-2 truncate text-lg font-bold">${emoji ? emoji + ' ' : ''}${name}</h3>
                  ${hint ? `<p class="text-xs font-medium text-gray-500">${hint}</p>` : ''}
                  ${pet.story ? `<p class="mt-1 line-clamp-3 text-sm text-gray-700">${escapeHtml(pet.story)}</p>` : ''}
                  <a href="${escapeHtml(pet.link)}"
                     class="mt-3 flex items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                    Ver ficha
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                  </a>
                </div>`;
        }

        function positionWithOffset(position) {
            const key = `${position.lat.toFixed(5)}_${position.lng.toFixed(5)}`;
            const count = existingPositions.get(key) || 0;
            existingPositions.set(key, count + 1);
            const offset = count * 0.0002;
            return { lat: position.lat + offset, lng: position.lng + offset };
        }

        let sharedInfoWindow;

        function addOrUpdateMarker(pet) {
            const markerKey = pet.petId ?? `${pet.status}_${pet.latitude}_${pet.longitude}_${pet.name}`;
            if (existingMarkers[markerKey]) {
                return null;
            }

            const status = statusKey(pet.status);
            const species = speciesKey(pet.species);
            const position = positionWithOffset({
                lat: parseFloat(pet.latitude),
                lng: parseFloat(pet.longitude),
            });

            const marker = new google.maps.Marker({
                position,
                icon: markerIcon(status),
                label: markerLabel(species),
                title: pet.name || '',
            });
            marker.petStatus = status;
            marker.petSpecies = species;
            marker.visited = false;

            marker.addListener('click', function () {
                sharedInfoWindow.setContent(getInfoWindow(pet));
                sharedInfoWindow.open(map, marker);
                if (isNarrowScreen()) {
                    setPanelCollapsed(true, false);
                }
                if (!marker.visited) {
                    marker.visited = true;
                    marker.setIcon(markerIcon(status, true));
                }
            });

            existingMarkers[markerKey] = marker;
            allMarkers.push(marker);

            return marker;
        }

        function isVisible(marker) {
            return statusFilters[marker.petStatus] && speciesFilters[marker.petSpecies];
        }

        function applyFilters() {
            clusterer.clearMarkers();
            clusterer.addMarkers(allMarkers.filter(isVisible));
            if (sharedInfoWindow) {
                sharedInfoWindow.close();
            }
        }

        function renderLegend() {
            renderSpeciesFilter();

            const legend = document.getElementById('map-legend');
            let total = 0;
            legend.innerHTML = Object.keys(STATUSES).map((key) => {
                // Status count reflects the active species selection.
                const count = allMarkers.filter((m) => m.petStatus === key && speciesFilters[m.petSpecies]).length;
                const { color, label } = STATUSES[key];
                const active = statusFilters[key];
                if (active) {
                    total += count;
                }
                return `<li>
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-1.5 py-1 hover:bg-gray-100 dark:hover:bg-gray-700 ${active ? '' : 'opacity-50'}">
                        <input type="checkbox" data-status="${key}" ${active ? 'checked' : ''}
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="inline-block h-3 w-3 rounded-full" style="background:${color}"></span>
                        <span class="flex-1 text-sm text-gray-700 dark:text-gray-200">${label}</span>
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">${count}</span>
                    </label>
                </li>`;
            }).join('');
            document.getElementById('map-total').textContent = total;
            const filtered = Object.values(statusFilters).includes(false) || !speciesFilters.dog || !speciesFilters.cat;
            document.getElementById('map-filters-dot').classList.toggle('hidden', !filtered);

            legend.querySelectorAll('input[data-status]').forEach((input) => {
                input.addEventListener('change', function () {
                    statusFilters[this.dataset.status] = this.checked;
                    applyFilters();
                    renderLegend();
                });
            });
        }

        function renderSpeciesFilter() {
            const container = document.getElementById('map-species');
            container.innerHTML = ['dog', 'cat'].map((key) => {
                // Species count reflects the active status selection.
                const count = allMarkers.filter((m) => m.petSpecies === key && statusFilters[m.petStatus]).length;
                const active = speciesFilters[key];
                const { emoji, label } = SPECIES[key];
                return `<button type="button" data-species="${key}"
                    class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border px-2 py-1.5 text-sm font-semibold transition ${active
                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-900/50 dark:text-indigo-200'
                        : 'border-gray-200 bg-white text-gray-400 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-500'}">
                    <span>${emoji}</span><span>${label}</span>
                    <span class="text-xs font-semibold ${active ? 'text-indigo-500 dark:text-indigo-300' : 'text-gray-400'}">${count}</span>
                </button>`;
            }).join('');

            container.querySelectorAll('button[data-species]').forEach((btn) => {
                btn.addEventListener('click', function () {
                    speciesFilters[this.dataset.species] = !speciesFilters[this.dataset.species];
                    applyFilters();
                    renderLegend();
                });
            });
        }

        // --- Filter panel collapse ---------------------------------------------------
        const PANEL_STORAGE_KEY = 'map-panel-collapsed';

        function isNarrowScreen() {
            return window.matchMedia('(max-width: 639px)').matches;
        }

        function setPanelCollapsed(collapsed, remember = true) {
            document.getElementById('map-panel-body').classList.toggle('hidden', collapsed);
            document.getElementById('map-panel-toggle').setAttribute('aria-expanded', String(!collapsed));
            // Chevron points where the panel will move: a phone sheet opens upward, the desktop card downward.
            const chevron = document.getElementById('map-panel-chevron').classList;
            chevron.toggle('rotate-180', collapsed);
            chevron.toggle('sm:rotate-0', collapsed);
            chevron.toggle('sm:rotate-180', !collapsed);
            document.getElementById('map-panel').classList.toggle('sm:w-64', !collapsed);
            if (remember) {
                try {
                    localStorage.setItem(PANEL_STORAGE_KEY, collapsed ? '1' : '0');
                } catch (e) { /* storage unavailable: keep in-memory state only */ }
            }
        }

        function initPanel() {
            let stored = null;
            try {
                stored = localStorage.getItem(PANEL_STORAGE_KEY);
            } catch (e) { /* storage unavailable */ }
            // Phones start collapsed so the panel never hides the pins.
            setPanelCollapsed(stored === null ? isNarrowScreen() : stored === '1', false);

            document.getElementById('map-panel-toggle').addEventListener('click', function () {
                setPanelCollapsed(this.getAttribute('aria-expanded') === 'true');
            });
        }

        function setLoading(isLoading) {
            document.getElementById('map-loading').classList.toggle('hidden', !isLoading);
            document.getElementById('map-loading').classList.toggle('flex', isLoading);
        }

        function setTruncated(isTruncated) {
            document.getElementById('map-truncated').classList.toggle('hidden', !isTruncated);
            document.getElementById('map-truncated').classList.toggle('flex', isTruncated);
        }

        // --- Match lines (lost <-> found comparisons) -------------------------------
        const matchLines = [];
        let matchesLoaded = false;

        const MATCH_DASH = {
            path: 'M 0,-1 0,1',
            strokeOpacity: 1,
            strokeColor: '#4f46e5',
            scale: 3,
        };

        function buildMatchLine(match) {
            const path = [
                { lat: match.lost.lat, lng: match.lost.lng },
                { lat: match.found.lat, lng: match.found.lng },
            ];
            const line = new google.maps.Polyline({
                path,
                geodesic: true,
                strokeColor: '#4f46e5',
                strokeOpacity: 0,
                icons: [{ icon: MATCH_DASH, offset: '0', repeat: '14px' }],
                zIndex: 5,
            });

            const setHighlighted = (on) => {
                line.setOptions({
                    icons: [{ icon: { ...MATCH_DASH, scale: on ? 4 : 3 }, offset: '0', repeat: '14px' }],
                });
            };
            line.addListener('mouseover', () => setHighlighted(true));
            line.addListener('mouseout', () => setHighlighted(false));

            line.addListener('click', (event) => {
                sharedInfoWindow.setContent(
                    `<div class="p-1 text-center">
                        <div class="text-lg font-bold text-indigo-700">Similitud ${match.match}%</div>
                        <a href="${match.url}" class="mt-1 inline-block font-semibold text-indigo-600 underline">Ver comparativa</a>
                    </div>`);
                sharedInfoWindow.setPosition(event.latLng);
                sharedInfoWindow.open(map);
            });

            return line;
        }

        async function loadMatches() {
            if (matchesLoaded) {
                return;
            }
            try {
                const response = await fetch('/api/pet-matches', {
                    method: 'GET',
                    headers: { 'Content-Type': 'application/json' },
                });
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                const data = await response.json();
                data.matches.forEach((match) => matchLines.push(buildMatchLine(match)));
                matchesLoaded = true;

                const countEl = document.getElementById('map-matches-count');
                countEl.textContent = data.matches.length;
                countEl.classList.remove('hidden');
            } catch (error) {
                console.error('Failed to load matches:', error);
            }
        }

        async function setMatchesVisible(visible) {
            if (visible) {
                await loadMatches();
            }
            matchLines.forEach((line) => line.setMap(visible ? map : null));
        }

        let activeRequests = 0;
        let lastFetchBounds = null;
        let lastTruncated = false;

        // True when every marker for `bounds` is already loaded: the last fetch fully
        // covered this area and was not capped (a capped result may hide pets that a
        // tighter view would reveal).
        function alreadyCovered(bounds) {
            return lastFetchBounds
                && !lastTruncated
                && lastFetchBounds.contains(bounds.getNorthEast())
                && lastFetchBounds.contains(bounds.getSouthWest());
        }

        async function loadPets(bounds) {
            if (alreadyCovered(bounds)) {
                return;
            }

            const northEast = bounds.getNorthEast().toJSON();
            const southWest = bounds.getSouthWest().toJSON();

            activeRequests += 1;
            setLoading(true);
            try {
                const response = await fetch(
                    `/api/pets?northEast=${JSON.stringify(northEast)}&southWest=${JSON.stringify(southWest)}`, {
                        method: 'GET',
                        headers: { 'Content-Type': 'application/json' },
                    });
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                const data = await response.json();
                const newMarkers = [];
                data.pets.forEach((pet) => {
                    const marker = addOrUpdateMarker(pet);
                    if (marker) {
                        newMarkers.push(marker);
                    }
                });
                if (newMarkers.length) {
                    clusterer.addMarkers(newMarkers.filter(isVisible));
                    renderLegend();
                }
                setTruncated(Boolean(data.truncated));
                lastFetchBounds = bounds;
                lastTruncated = Boolean(data.truncated);
            } catch (error) {
                console.error('Failed to load pets:', error);
            } finally {
                activeRequests -= 1;
                if (activeRequests === 0) {
                    setLoading(false);
                }
            }
        }

        const DARK_MAP_STYLE = [
            { elementType: 'geometry', stylers: [{ color: '#242f3e' }] },
            { elementType: 'labels.text.stroke', stylers: [{ color: '#242f3e' }] },
            { elementType: 'labels.text.fill', stylers: [{ color: '#9ca5b3' }] },
            { featureType: 'poi', stylers: [{ visibility: 'off' }] },
            { featureType: 'transit', stylers: [{ visibility: 'off' }] },
            { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#38414e' }] },
            { featureType: 'road', elementType: 'geometry.stroke', stylers: [{ color: '#212a37' }] },
            { featureType: 'road', elementType: 'labels.text.fill', stylers: [{ color: '#9ca5b3' }] },
            { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#17263c' }] },
            { featureType: 'landscape', stylers: [{ color: '#2b3544' }] },
            { featureType: 'administrative', elementType: 'geometry', stylers: [{ visibility: 'simplified' }] },
        ];

        const LIGHT_MAP_STYLE = [
            { featureType: 'poi', stylers: [{ visibility: 'off' }] },
            { featureType: 'transit', stylers: [{ visibility: 'off' }] },
            { featureType: 'road', stylers: [{ visibility: 'simplified' }] },
            { featureType: 'landscape', stylers: [{ visibility: 'simplified' }] },
            { featureType: 'administrative', stylers: [{ visibility: 'simplified' }] },
        ];

        function clusterRenderer() {
            return {
                render({ count, position }) {
                    const size = count < 10 ? 40 : count < 100 ? 48 : 56;
                    const svg = `data:image/svg+xml;charset=UTF-8,` + encodeURIComponent(
                        `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 ${size} ${size}">
                            <circle cx="${size / 2}" cy="${size / 2}" r="${size / 2}" fill="#4f46e5" fill-opacity="0.9"/>
                            <circle cx="${size / 2}" cy="${size / 2}" r="${size / 2 - 5}" fill="#4f46e5"/>
                        </svg>`);
                    return new google.maps.Marker({
                        position,
                        icon: { url: svg, scaledSize: new google.maps.Size(size, size), anchor: new google.maps.Point(size / 2, size / 2) },
                        label: { text: String(count), color: '#fff', fontSize: '13px', fontWeight: '700' },
                        zIndex: 1000 + count,
                    });
                },
            };
        }

        window.initMap = function () {
            const viewCenter = @json($viewCenter);
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;

            map = new google.maps.Map(document.getElementById('map'), {
                zoom: 10,
                center: viewCenter,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
                styles: prefersDark ? DARK_MAP_STYLE : LIGHT_MAP_STYLE,
            });

            sharedInfoWindow = new google.maps.InfoWindow({ maxWidth: 280 });
            clusterer = new markerClusterer.MarkerClusterer({ map, markers: [], renderer: clusterRenderer() });

            renderLegend();
            initPanel();

            document.getElementById('map-locate').addEventListener('click', function () {
                if (!navigator.geolocation) {
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const here = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                        map.setCenter(here);
                        map.setZoom(13);
                        new google.maps.Marker({
                            position: here,
                            map,
                            icon: {
                                path: google.maps.SymbolPath.CIRCLE,
                                scale: 8,
                                fillColor: '#4f46e5',
                                fillOpacity: 1,
                                strokeColor: '#fff',
                                strokeWeight: 3,
                            },
                            title: 'Tu ubicación',
                            zIndex: 2000,
                        });
                    },
                    () => { /* denied or unavailable: ignore silently */ },
                );
            });

            document.getElementById('map-matches-toggle').addEventListener('change', function () {
                setMatchesVisible(this.checked);
            });

            let idleTimer;
            map.addListener('idle', function () {
                clearTimeout(idleTimer);
                idleTimer = setTimeout(function () {
                    loadPets(map.getBounds());
                }, 300);
            });
        };
    </script>
@endsection
