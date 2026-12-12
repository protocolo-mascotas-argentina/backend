@extends('layouts.dashboard')

@section('title', 'Mapa de cobertura')
@section('heading', 'Mapa de cobertura')
@section('subheading', 'Cada círculo es el alcance de un grupo del directorio: su centro y su radio en kilómetros')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style @cspNonce>
        #social-groups-map { height: 32rem; }
        #social-groups-map .leaflet-popup-content { margin: 0.75rem; min-width: 12rem; }
        .sg-popup-title { font-weight: 700; }
        .sg-popup-meta { color: #6b7280; font-size: 0.75rem; }
        .sg-popup-links { display: flex; gap: 0.75rem; margin-top: 0.5rem; font-size: 0.75rem; }
    </style>
@endpush

@section('content')
    <div class="flex flex-col gap-6">

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.social-groups.index') }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                Directorio de grupos
            </a>
            <a href="{{ route('admin.social-groups.create') }}" class="dui-btn dui-btn-secondary dui-btn-sm">
                Nuevo grupo
            </a>
        </div>

        @include('admin.social-groups._flash')

        <form method="GET" action="{{ route('admin.social-groups.map') }}"
            class="dui-card grid grid-cols-1 gap-3 border border-base-300 bg-base-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nombre, zona o url"
                class="dui-input dui-input-bordered dui-input-sm w-full lg:col-span-2">

            <select name="platform" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                <option value="">Toda plataforma</option>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->value }}" @selected(($filters['platform'] ?? '') === $platform->value)>
                        {{ $platform->label() }}
                    </option>
                @endforeach
            </select>

            <select name="species" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                <option value="">Toda especie</option>
                @foreach ($speciesOptions as $species)
                    <option value="{{ $species->value }}" @selected(($filters['species'] ?? '') === $species->value)>
                        {{ $species === \App\Utils\Enums\Species::DOG ? 'Perros' : ($species === \App\Utils\Enums\Species::CAT ? 'Gatos' : 'Ambas') }}
                    </option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <select name="status" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                    <option value="">Todo estado</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="dui-btn dui-btn-neutral dui-btn-sm">Filtrar</button>
            </div>
        </form>

        <div class="dui-card border border-base-300 bg-base-100 p-4">
            <div class="mb-3 flex flex-wrap items-center gap-3">
                <span class="text-sm font-medium text-base-content">
                    {{ trans_choice(':count grupo en el mapa|:count grupos en el mapa', $markers->count()) }}
                </span>
                @foreach ($platforms as $platform)
                    <label class="flex cursor-pointer items-center gap-1.5 text-sm text-base-content/70">
                        <input type="checkbox" checked data-platform-toggle="{{ $platform->value }}"
                            class="dui-checkbox dui-checkbox-xs">
                        <span class="inline-block h-3 w-3 rounded-full" data-platform-swatch="{{ $platform->value }}"></span>
                        {{ $platform->label() }}
                    </label>
                @endforeach
            </div>

            <div id="social-groups-map" class="w-full rounded-lg border border-base-300"></div>

            <p class="mt-3 text-xs text-base-content/50">
                Los grupos ocultos se dibujan punteados. El radio es el que tiene cargado cada grupo, no una medición real
                de su alcance.
            </p>
        </div>

        @if ($unlocated->isNotEmpty())
            <div class="dui-card border border-warning/40 bg-warning/10 p-4">
                <h2 class="text-base font-bold text-base-content">
                    {{ trans_choice(':count grupo sin coordenadas|:count grupos sin coordenadas', $unlocated->count()) }}
                </h2>
                <p class="mb-2 text-sm text-base-content/70">
                    No se pueden dibujar en el mapa ni recomendar por zona hasta que tengan centro y radio.
                </p>
                <ul class="flex flex-col gap-1 text-sm">
                    @foreach ($unlocated as $group)
                        <li>
                            <a href="{{ route('admin.social-groups.edit', $group) }}" class="hover:underline">
                                {{ $group->name }}
                            </a>
                            <span class="text-xs text-base-content/60">— {{ $group->platform->label() }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script @cspNonce src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script @cspNonce>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof L === 'undefined') {
                console.error('Leaflet failed to load.');
                return;
            }

            const groups = @json($markers);
            const colors = { F: '#1877F2', W: '#25D366', T: '#229ED9', I: '#E1306C' };
            const fallbackColor = '#6b7280';
            const argentina = [-38.4161, -63.6167];

            document.querySelectorAll('[data-platform-swatch]').forEach(function (swatch) {
                swatch.style.backgroundColor = colors[swatch.dataset.platformSwatch] || fallbackColor;
            });

            const map = L.map('social-groups-map').setView(argentina, 4);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            // One layer per platform so the legend checkboxes can add and remove them.
            const layers = {};

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (char) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
                });
            }

            function popupHtml(group) {
                const stars = group.rating ? '★'.repeat(group.rating) : 'sin puntaje';
                const members = group.members_count ? escapeHtml(group.members_count.toLocaleString('es-AR')) + ' miembros' : '';
                const meta = [group.platform_label, group.species_label, group.area_label, stars, members]
                    .filter(Boolean)
                    .map(escapeHtml)
                    .join(' · ');

                return '<div class="sg-popup-title">' + escapeHtml(group.name) + '</div>'
                    + '<div class="sg-popup-meta">' + meta + '</div>'
                    + '<div class="sg-popup-meta">Radio ' + escapeHtml(group.radius_km) + ' km'
                    + (group.active ? '' : ' · ' + escapeHtml(group.status_label)) + '</div>'
                    + '<div class="sg-popup-links">'
                    + '<a href="' + escapeHtml(group.url) + '" target="_blank" rel="noopener noreferrer">Abrir grupo</a>'
                    + '<a href="' + escapeHtml(group.edit_url) + '">Editar</a>'
                    + '</div>';
            }

            groups.forEach(function (group) {
                const color = colors[group.platform] || fallbackColor;
                const center = [group.lat, group.lng];

                const circle = L.circle(center, {
                    radius: group.radius_km * 1000,
                    color: color,
                    weight: 2,
                    opacity: group.active ? 0.9 : 0.5,
                    fillColor: color,
                    fillOpacity: group.active ? 0.12 : 0.05,
                    dashArray: group.active ? null : '6 6',
                });

                const dot = L.circleMarker(center, {
                    radius: 4,
                    color: color,
                    fillColor: color,
                    fillOpacity: 1,
                    weight: 1,
                });

                const html = popupHtml(group);
                circle.bindPopup(html);
                dot.bindPopup(html);
                dot.bindTooltip(group.name, { direction: 'top' });

                layers[group.platform] = layers[group.platform] || L.layerGroup();
                layers[group.platform].addLayer(circle).addLayer(dot);
            });

            Object.values(layers).forEach(function (layer) {
                layer.addTo(map);
            });

            if (groups.length > 0) {
                map.fitBounds(L.featureGroup(Object.values(layers)).getBounds(), { padding: [24, 24] });
            }

            document.querySelectorAll('[data-platform-toggle]').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    const layer = layers[checkbox.dataset.platformToggle];

                    if (!layer) {
                        return;
                    }

                    checkbox.checked ? layer.addTo(map) : map.removeLayer(layer);
                });
            });
        });
    </script>
@endpush
