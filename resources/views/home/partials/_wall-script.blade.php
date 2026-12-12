@push('scripts')
<script @cspNonce>
    document.addEventListener('alpine:init', () => {
        Alpine.data('petWall', ({ endpoint, initialCursor, front = false, empty = false, nearby = false }) => ({
            endpoint,
            front,
            empty,
            nearby,
            reloading: false,
            reloadToken: 0,
            cursor: initialCursor ?? null,
            loading: false,
            error: false,
            done: initialCursor === null,
            observer: null,
            autoLoaded: 0,
            maxAutoLoads: 2,

            open: false,
            current: {},
            index: -1,
            pushedState: false,
            lastFocused: null,
            dragStartY: null,
            dragOffset: 0,
            photoLoaded: false,
            skipNextPop: false,
            ignoreClicksUntil: 0,
            booted: false,

            init() {
                /* Alpine calls this automatically; the guard keeps a stray x-init or a
                   re-initialised node from binding these listeners twice. */
                if (this.booted) return;
                this.booted = true;

                /* Delegated so tiles appended by infinite scroll work without re-binding. */
                const onTileClick = (event) => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                    if (Date.now() < this.ignoreClicksUntil) return;

                    const tile = event.target.closest('.mm-tile');
                    if (!tile) return;

                    event.preventDefault();
                    this.openTile(tile);
                };
                document.getElementById('mm-wall')?.addEventListener('click', onTileClick);
                document.getElementById('mm-recent')?.addEventListener('click', onTileClick);

                window.addEventListener('popstate', () => {
                    if (this.skipNextPop) {
                        this.skipNextPop = false;

                        return;
                    }

                    this.syncFromHash(false);
                });
                this.syncFromHash(false);

                this.watchSentinel();
            },

            watchSentinel() {
                this.observer?.disconnect();
                this.observer = null;

                if (this.done || !this.$refs.sentinel) return;

                /* Auto-load a couple of chunks, then hand control to the button
                   so the page stays finite and the footer remains reachable. */
                this.observer = new IntersectionObserver((entries) => {
                    if (!entries[0].isIntersecting) return;

                    if (this.autoLoaded >= this.maxAutoLoads) {
                        this.observer.disconnect();
                        return;
                    }

                    this.autoLoaded++;
                    this.loadMore();
                }, { rootMargin: '800px 0px' });

                this.observer.observe(this.$refs.sentinel);
            },

            tiles() {
                return Array.from(document.querySelectorAll('#mm-recent .mm-tile, #mm-wall .mm-tile'));
            },

            feedUrl(cursor) {
                const params = new URLSearchParams({ cursor: cursor ?? '' });
                if (this.front) params.set('front', '1');

                return `${this.endpoint}?${params}`;
            },

            /** Filters changed: fetch the first chunk and the sightings strip again. */
            async reload() {
                const token = ++this.reloadToken;

                this.reloading = true;
                this.error = false;

                try {
                    const response = await fetch(this.feedUrl(null), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });

                    if (!response.ok) throw new Error('HTTP ' + response.status);

                    const data = await response.json();

                    /* A newer filter change won the race. */
                    if (token !== this.reloadToken) return;

                    document.getElementById('mm-wall').innerHTML = data.html ?? '';
                    document.getElementById('mm-recent').innerHTML = data.sightings ?? '';

                    this.cursor = data.cursor;
                    this.done = !!data.done;
                    this.empty = !data.html?.trim() && !data.sightings?.trim();
                    this.autoLoaded = 0;
                    this.watchSentinel();
                } catch (e) {
                    if (token === this.reloadToken) this.error = true;
                } finally {
                    if (token === this.reloadToken) this.reloading = false;
                }
            },

            get hasPrev() {
                return this.index > 0;
            },

            get hasNext() {
                return this.index > -1 && this.index < this.tiles().length - 1;
            },

            openTile(el, push = true) {
                if (!this.open) {
                    this.lastFocused = document.activeElement;
                }

                this.photoLoaded = false;
                this.current = { ...el.dataset };
                this.index = this.tiles().indexOf(el);
                this.open = true;
                this.dragOffset = 0;
                document.body.style.overflow = 'hidden';

                this.$nextTick(() => {
                    this.$refs.panel?.scrollTo({ top: 0 });
                    this.$refs.panel?.focus({ preventScroll: true });

                    /* A cached photo is already complete and fires no load event. */
                    const photo = this.$refs.photo;
                    if (photo?.complete && photo.naturalWidth > 0) {
                        this.photoLoaded = true;
                    }
                });

                const hash = '#mmn-' + el.dataset.mmn;

                if (push) {
                    history.pushState({ mmn: el.dataset.mmn }, '', hash);
                    this.pushedState = true;
                } else if (location.hash !== hash) {
                    history.replaceState({ mmn: el.dataset.mmn }, '', hash);
                }

                this.preload(this.index + 1);
                this.preload(this.index - 1);
            },

            close() {
                if (!this.open) return;

                const hadPushedState = this.pushedState;

                this.pushedState = false;

                /* Close first: waiting for popstate made the tap feel ignored,
                   because that event is delivered asynchronously. */
                this.dismiss();

                if (hadPushedState) {
                    this.skipNextPop = true;
                    history.back();
                } else if (location.hash) {
                    history.replaceState(null, '', location.pathname + location.search);
                }
            },

            dismiss() {
                this.open = false;
                this.index = -1;
                this.dragOffset = 0;
                this.dragStartY = null;
                document.body.style.overflow = '';

                /* Send the keyboard back to the photo it came from. */
                if (this.lastFocused && document.contains(this.lastFocused)) {
                    this.lastFocused.focus({ preventScroll: true });
                }

                this.lastFocused = null;
            },

            /* Swipe the sheet down to dismiss — only from the top of its scroll. */
            dragStart(event) {
                if (!window.matchMedia('(max-width: 639px)').matches) return;
                if ((this.$refs.panel?.scrollTop ?? 0) > 0) return;

                this.dragStartY = event.touches[0].clientY;
            },

            dragMove(event) {
                if (this.dragStartY === null) return;

                const delta = event.touches[0].clientY - this.dragStartY;

                this.dragOffset = delta > 0 ? delta : 0;
            },

            dragEnd() {
                if (this.dragStartY === null) return;

                const dismissed = this.dragOffset > 90;

                this.dragStartY = null;
                this.dragOffset = 0;

                if (dismissed) {
                    this.ignoreClicksUntil = Date.now() + 400;
                    this.close();
                }
            },

            /* Keep Tab inside the dialog so the close controls are always reachable. */
            trapTab(event) {
                const panel = this.$refs.panel;
                if (!panel) return;

                const focusable = Array.from(
                    panel.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')
                ).filter((el) => el.offsetParent !== null);

                if (focusable.length === 0) {
                    event.preventDefault();
                    panel.focus();

                    return;
                }

                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                const active = document.activeElement;

                if (event.shiftKey && (active === first || active === panel)) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && active === last) {
                    event.preventDefault();
                    first.focus();
                }
            },

            step(delta) {
                if (!this.open) return;

                const tiles = this.tiles();
                const next = this.index + delta;

                if (next < 0 || next >= tiles.length) return;

                this.openTile(tiles[next], false);
            },

            preload(index) {
                if (index < 0) return;

                const tile = this.tiles()[index];
                if (!tile) return;

                const img = new Image();
                img.src = tile.dataset.thumb;
            },

            /** Keeps the modal in sync with #mmn-123 so back/forward and deep links work. */
            syncFromHash(push = true) {
                const match = location.hash.match(/^#mmn-(\d+)$/);

                if (!match) {
                    if (this.open) this.dismiss();
                    return;
                }

                const tile = this.tiles().find((el) => el.dataset.mmn === match[1]);

                if (!tile) {
                    if (this.open) this.dismiss();
                    return;
                }

                this.openTile(tile, push);
            },

            async loadMore() {
                if (this.loading || this.done || this.reloading) return;

                this.loading = true;
                this.error = false;

                try {
                    const response = await fetch(this.feedUrl(this.cursor), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });

                    if (!response.ok) throw new Error('HTTP ' + response.status);

                    const data = await response.json();

                    if (data.html) {
                        document.getElementById('mm-wall').insertAdjacentHTML('beforeend', data.html);
                    }

                    this.cursor = data.cursor;
                    this.done = !!data.done;

                    if (this.done && this.observer) {
                        this.observer.disconnect();
                    }
                } catch (e) {
                    this.error = true;
                } finally {
                    this.loading = false;
                }
            },
        }));
    });
</script>
@endpush
