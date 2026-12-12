// Use the global Alpine instance
document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.Alpine !== 'undefined') {
        window.Alpine.data('searchPets', (initialFilters, dogBreeds, catBreeds, coatColors, tags) => ({
        // State
        filters: { ...initialFilters },
        results: [],
        resultsCount: 0,
        loading: false,
        advancedOpen: false,
        showMap: false,
        userLocation: null,
        tomSelectInstance: null,

        // Computed
        get hasResults() {
            return this.results.length > 0;
        },

        get currentBreeds() {
            return this.filters.species === 'DOG' ? dogBreeds :
                   this.filters.species === 'CAT' ? catBreeds : dogBreeds;
        },

        // Initialization
        init() {
            this.initGeolocation();
            this.$nextTick(() => {
                this.initTomSelect();
                this.initAutoRefreshListeners();
            });
        },

        initializeFromUrl() {
            // Parse URL params and auto-search if present
            const params = new URLSearchParams(window.location.search);

            if (params.has('condition') || params.has('species') || params.has('city')) {
                this.$nextTick(() => this.performSearch(false));
            }
        },

        initGeolocation() {
            // Try to detect location automatically but don't force it
            if (!navigator.geolocation) {
                console.log('Geolocation not supported by browser');
                return;
            }

            if (this.filters.city || this.filters.latitude) {
                console.log('Location already set, skipping auto-detection');
                return;
            }

            console.log('Requesting device location...');
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.userLocation = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };

                    // Only auto-set if no location in filters
                    if (!this.filters.latitude && !this.filters.longitude && !this.filters.city) {
                        this.filters.latitude = position.coords.latitude;
                        this.filters.longitude = position.coords.longitude;
                        console.log('Device location detected and applied:', this.userLocation);
                    }
                },
                (error) => {
                    console.warn('Geolocation error:', error.code, error.message);

                    // Log specific error types for debugging
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            console.warn('User denied geolocation permission');
                            break;
                        case error.POSITION_UNAVAILABLE:
                            console.warn('Location information unavailable');
                            break;
                        case error.TIMEOUT:
                            console.warn('Geolocation request timed out');
                            break;
                        default:
                            console.warn('Unknown geolocation error');
                    }
                },
                {
                    enableHighAccuracy: false,
                    timeout: 10000,
                    maximumAge: 300000 // Cache for 5 minutes
                }
            );
        },

        initTomSelect() {
            // Initialize Tom Select for tags
            const tagSelect = document.getElementById('tags');
            if (tagSelect && typeof TomSelect !== 'undefined') {
                this.tomSelectInstance = new TomSelect(tagSelect, {
                    plugins: ['remove_button'],
                    maxItems: 5,
                    onItemAdd: () => this.updateTagsFilter(),
                    onItemRemove: () => this.updateTagsFilter()
                });
            }
        },

        updateTagsFilter() {
            const tagSelect = document.getElementById('tags');
            if (tagSelect) {
                this.filters.tags = Array.from(tagSelect.selectedOptions).map(o => o.value);
            }
        },

        initAutoRefreshListeners() {
            // Quick filters: auto-refresh on change (debounced)
            this.$watch('filters.condition', () => this.debouncedSearch());
            this.$watch('filters.species', () => {
                this.updateBreedOptions();
                this.debouncedSearch();
            });
            this.$watch('filters.state', () => this.debouncedSearch());
            this.$watch('filters.city', () => this.debouncedSearch());
            this.$watch('filters.radius', () => this.debouncedSearch());

            // Complex filters: NO auto-refresh (require manual search button)
            // - gender, breed_id, age_range, size, coat_*, tail_length, collar, tags, date
        },

        debouncedSearch: Alpine.debounce(function() {
            this.performSearch();
        }, 800),

        updateBreedOptions() {
            // Reset breed when species changes
            this.filters.breed_id = '';
        },

        async performSearch(updateUrl = true) {
            this.loading = true;

            try {
                // Build query params
                const params = new URLSearchParams();
                Object.entries(this.filters).forEach(([key, value]) => {
                    if (value !== null && value !== '' && value !== undefined) {
                        if (Array.isArray(value)) {
                            value.forEach(v => params.append(`${key}[]`, v));
                        } else {
                            params.append(key, value);
                        }
                    }
                });

                // Update URL if requested (for shareability)
                if (updateUrl) {
                    const newUrl = `${window.location.pathname}?${params.toString()}`;
                    window.history.pushState({}, '', newUrl);
                }

                // Fetch results
                const response = await fetch(`/api/buscar?${params.toString()}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();

                if (data.success) {
                    this.results = data.pets || [];
                    this.resultsCount = this.results.length;
                } else {
                    this.results = [];
                    this.resultsCount = 0;
                }

            } catch (error) {
                console.error('Search error:', error);
                if (typeof window.Swal !== 'undefined') {
                    window.Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Hubo un error al realizar la búsqueda. Por favor, intenta nuevamente.'
                    });
                }
            } finally {
                this.loading = false;
            }
        },

        toggleResultView() {
            this.showMap = !this.showMap;

            // Lazy-load Google Maps when toggled to map view
            if (this.showMap && this.hasResults) {
                this.$nextTick(() => {
                    this.initializeMap();
                });
            }
        },

        initializeMap() {
            // Map initialization would go here
            // This would use Google Maps API to render the results on a map
            console.log('Map initialization placeholder');
        },

        discardResult(petId) {
            this.results = this.results.filter(r => r.id !== petId);
            this.resultsCount = this.results.length;
        },

        clearLocation() {
            this.filters.latitude = null;
            this.filters.longitude = null;
            this.filters.city = '';
            this.filters.state = '';
            this.userLocation = null;
        }
    }));
    }
});
