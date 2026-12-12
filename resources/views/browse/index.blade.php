@extends('layouts.landing')

@section('title', 'Explorar Mascotas')

@section('content')

@include('landing.header')

<div
    x-data="{
        loading: false,
        showFilters: true,
        showColors: {{ ($coatColor1 || $coatColor2 || $coatColor3) ? 'true' : 'false' }},
        coatColor1: '{{ $coatColor1 ?? '' }}',
        coatColor2: '{{ $coatColor2 ?? '' }}',
        coatColor3: '{{ $coatColor3 ?? '' }}',
        guestLimited: false,
        debounceTimer: null,
        throttleCountdown: 0,
        throttleTotal: 0,
        throttlePendingQuery: null,
        throttleTimer: null,

        init() {
            // Intercept pagination links inside results via event delegation
            document.getElementById('browse-results').addEventListener('click', (e) => {
                const link = e.target.closest('a[href*=\'{{ addslashes(route('browse-pets.index')) }}\']');
                if (link) {
                    e.preventDefault();
                    const url = new URL(link.href);
                    this.submitFiltersWithQuery(url.search.slice(1));
                }
            });

            // Sync on browser back/forward
            window.addEventListener('popstate', () => {
                this.submitFiltersWithQuery(window.location.search.slice(1));
            });
        },

        submitFilters() {
            const params = new URLSearchParams(new FormData(this.$refs.filterForm));
            this.submitFiltersWithQuery(params.toString());
        },

        submitFiltersWithQuery(queryString) {
            if (this.guestLimited) {
                return;
            }
            if (this.throttleCountdown > 0) {
                this.throttlePendingQuery = queryString;
                return;
            }
            if (this.debounceTimer) clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => {
                this.debounceTimer = null;
                this.fetchResults(queryString);
            }, 2000);
        },

        async fetchResults(queryString) {
            this.loading = true;
            try {
                const url = '{{ route('browse-pets.index') }}?' + queryString;
                const resp = await fetch(url, {
                    headers: {
                        'X-Browse-Ajax': '1',
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                });
                if (resp.status === 429) {
                    const retryAfter = parseInt(resp.headers.get('Retry-After') || '60');
                    this.startThrottleCountdown(retryAfter, queryString);
                    return;
                }
                if (!resp.ok) throw new Error('Network error');
                const data = await resp.json();
                if (data.limited) {
                    this.guestLimited = true;
                    return;
                }
                document.getElementById('browse-results').innerHTML = data.html;
                history.pushState(null, '', url);
            } catch (e) {
                window.location.href = '{{ route('browse-pets.index') }}?' + queryString;
            } finally {
                this.loading = false;
            }
        },

        startThrottleCountdown(seconds, queryString) {
            if (this.throttleTimer) clearInterval(this.throttleTimer);
            this.throttleCountdown = seconds;
            this.throttleTotal = seconds;
            this.throttlePendingQuery = queryString;
            this.throttleTimer = setInterval(() => {
                this.throttleCountdown--;
                if (this.throttleCountdown <= 0) {
                    clearInterval(this.throttleTimer);
                    this.throttleTimer = null;
                    this.fetchResults(this.throttlePendingQuery);
                }
            }, 1000);
        }
    }"
>
    {{-- Sticky filter bar (no x-data — inherits from parent) --}}
    @include('browse.partials._filter-bar')

    {{-- Throttle countdown banner --}}
    <div
        x-show="throttleCountdown > 0"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="bg-amber-50 dark:bg-amber-900/20 border-b border-amber-200 dark:border-amber-800"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-amber-500 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-amber-800 dark:text-amber-200">
                        Demasiadas solicitudes. Reintentando en
                        <span x-text="throttleCountdown" class="font-bold tabular-nums"></span> s...
                    </p>
                    <div class="mt-1.5 h-1.5 bg-amber-200 dark:bg-amber-800 rounded-full overflow-hidden">
                        <div
                            class="h-full bg-amber-500 dark:bg-amber-400 rounded-full transition-[width] duration-1000 ease-linear"
                            :style="'width: ' + Math.round(throttleCountdown / throttleTotal * 100) + '%'"
                        ></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Guest lookup limit banner --}}
    @guest
    <div
        x-show="guestLimited"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="bg-indigo-50 dark:bg-indigo-900/20 border-b border-indigo-200 dark:border-indigo-800"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex flex-col sm:flex-row items-center gap-4">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <svg class="w-6 h-6 text-indigo-500 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-indigo-800 dark:text-indigo-200">
                            Alcanzaste el límite de búsquedas como invitado
                        </p>
                        <p class="text-xs text-indigo-700 dark:text-indigo-300">
                            Priorizamos el uso de esta herramienta para miembros de la comunidad mascotera. Registrate gratis para acceder a filtros ilimitados y encontrar mascotas más fácilmente.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('login') }}"
                       class="px-4 py-2 text-sm font-medium text-indigo-700 dark:text-indigo-300 bg-white dark:bg-gray-800 border border-indigo-300 dark:border-indigo-600 rounded-lg hover:bg-indigo-50 dark:hover:bg-indigo-900/40 transition">
                        Ingresar
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-4 py-2 text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow transition">
                        Registrarse gratis
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endguest

    {{-- Results area --}}
    <div class="bg-gray-100 dark:bg-gray-900 min-h-screen transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 relative">

            {{-- Loading overlay --}}
            <div
                x-show="loading"
                x-cloak
                class="absolute inset-0 z-10 bg-gray-100/70 dark:bg-gray-900/70 flex items-start justify-center pt-20 rounded-lg"
            >
                <div class="flex items-center gap-3 bg-white dark:bg-gray-800 px-5 py-3 rounded-xl shadow-lg">
                    <svg class="animate-spin h-5 w-5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Filtrando...</span>
                </div>
            </div>

            {{-- Results (replaced by AJAX) --}}
            <div
                id="browse-results"
                :class="loading ? 'opacity-40 pointer-events-none select-none' : ''"
                class="transition-opacity duration-150"
            >
                @include('browse.partials._results')
            </div>
        </div>
    </div>
</div>

@endsection
