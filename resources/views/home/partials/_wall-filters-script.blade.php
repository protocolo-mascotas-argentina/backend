@once
@push('scripts')
<script @cspNonce>
    document.addEventListener('alpine:init', () => {
        /**
         * Species and "near me" for the front wall and the /listado pages. Remembered in the mm_wall
         * cookie (position rounded to ~1 km) so the server renders the same
         * wall on the next visit.
         */
        Alpine.data('wallFilters', (initial) => ({
            radii: initial.radii,
            species: initial.species,
            nearby: initial.nearby,
            radius: initial.radius,
            lat: initial.lat,
            lng: initial.lng,
            menu: false,
            locating: false,
            notice: '',
            noticeTimer: null,

            init() {
                this.$el.closest('main')?.addEventListener('wall-filters-widen', () => this.widen());

                if (this.nearby) this.refreshPosition();
            },

            setSpecies(value) {
                if (this.species === value) return;

                this.species = value;
                this.commit();
            },

            setRadius(km) {
                this.menu = false;
                if (this.radius === km) return;

                this.radius = km;
                this.commit();
            },

            disableNearby() {
                this.menu = false;
                this.nearby = false;
                this.commit();
            },

            /* "Ver todos" on an empty wall: drop the circle first, then the species. */
            widen() {
                if (this.nearby) {
                    this.disableNearby();
                } else {
                    this.setSpecies('');
                }
            },

            enableNearby() {
                if (!('geolocation' in navigator)) {
                    this.flash('No pudimos saber tu ubicación.');
                    return;
                }

                this.locating = true;

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        this.locating = false;
                        this.lat = this.round(position.coords.latitude);
                        this.lng = this.round(position.coords.longitude);
                        this.nearby = true;
                        this.commit();
                    },
                    () => {
                        this.locating = false;
                        this.flash('No pudimos saber tu ubicación.');
                    },
                    { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 },
                );
            },

            /* Only when permission is already granted: never prompt on load. */
            async refreshPosition() {
                if (!navigator.permissions || !('geolocation' in navigator)) return;

                try {
                    const status = await navigator.permissions.query({ name: 'geolocation' });
                    if (status.state !== 'granted') return;
                } catch (e) {
                    return;
                }

                navigator.geolocation.getCurrentPosition((position) => {
                    const lat = this.round(position.coords.latitude);
                    const lng = this.round(position.coords.longitude);

                    if (this.distanceKm(lat, lng, this.lat, this.lng) <= 2) return;

                    this.lat = lat;
                    this.lng = lng;
                    this.commit();
                }, () => {}, { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 });
            },

            commit() {
                const value = JSON.stringify({
                    s: this.species,
                    z: this.nearby ? 1 : 0,
                    r: this.radius,
                    lat: this.nearby ? this.lat : null,
                    lng: this.nearby ? this.lng : null,
                });
                const secure = location.protocol === 'https:' ? '; Secure' : '';

                document.cookie = `mm_wall=${encodeURIComponent(value)}; path=/; max-age=31536000; SameSite=Lax${secure}`;

                this.$dispatch('wall-filters-changed', { nearby: this.nearby });
            },

            round(value) {
                return Math.round(value * 100) / 100;
            },

            distanceKm(lat1, lng1, lat2, lng2) {
                if (lat2 === null || lng2 === null) return Infinity;

                const rad = (deg) => deg * Math.PI / 180;
                const a = Math.sin(rad(lat2 - lat1) / 2) ** 2
                    + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(rad(lng2 - lng1) / 2) ** 2;

                return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            },

            flash(message) {
                this.notice = message;
                clearTimeout(this.noticeTimer);
                this.noticeTimer = setTimeout(() => { this.notice = ''; }, 3500);
            },
        }));
    });
</script>
@endpush
@endonce
