/**
 * "Repaso caso por caso": plays every post the engine scanned for a lost case
 * as a movie. Full slides show both pets side by side with the reasons the
 * engine ruled the post out; posts ruled out by a strict filter whose photos
 * do not call for a second look play as a montage: a grayscale grid a scanner
 * walks tile by tile, so the eye follows the search across the whole space.
 * Only what the scanner (or the viewer) actually reached counts as seen.
 *
 * Slides arrive in pages and the next page is fetched ahead of time. Progress
 * goes back in batches (every few seconds, and when the tab is hidden), never
 * one request per slide.
 */
const DWELL_FULL_MS = 6000;
const DWELL_TILE_MS = 1500;
const DWELL_STANDOUT_MS = 3000;
const STANDOUT_LEVEL = 70;
const STANDOUT_MARGIN = 15;
const SLIDE_PHOTO_MS = 2500;
const TILE_PHOTO_MS = 1000;
const MIN_PHOTO_MS = 1000;
const TILE_PHOTOS_SHOWN = 3;
const PRELOAD_FRAMES = 3;
const PRELOAD_TILES = 8;
const MAX_IMAGE_WAIT_MS = 4000;

/**
 * Photos already requested on this page, by URL: kept outside Alpine's
 * reactive state on purpose, it only ever grows and nothing renders from it.
 */
const imageLoads = new Map();
const MONTAGE_MAX = 24;
const FLUSH_MS = 5000;
const PREFETCH_FRAMES = 8;
const SUMMARY_TILES = [
    { key: "coverage", label: "Repasados", suffix: "%" },
    { key: "found", label: "Encontrados" },
    { key: "seen", label: "Avistajes" },
    { key: "urgent", label: "Avistajes urgentes" },
    { key: "kept", label: "En seguimiento" },
    { key: "rescued", label: "Segunda mirada por foto" },
    { key: "spared", label: "Reservaste" },
    { key: "promoted", label: "Pasaron a posible coincidencia" },
];

document.addEventListener("alpine:init", () => {
    window.Alpine.data("caseReview", (config) => ({
        lost: config.lost,
        staff: config.staff,
        endpoints: config.endpoints,
        pageSize: config.pageSize,
        reasons: config.reasons,
        hud: { ...config.hud },
        summaryTiles: SUMMARY_TILES,

        phase: "intro",
        scope: "current",
        filter: "all",

        slides: [],
        frames: [],
        total: 0,
        next: 0,
        loading: false,
        loader: null,
        generation: 0,
        error: null,

        index: 0,
        cursor: 0,
        playing: false,
        speed: 1,
        timer: null,
        lostPhoto: 0,
        tilePhoto: 0,
        autoCycle: true,
        slideCycle: null,
        tileCycle: null,
        theirPhoto: 0,
        lightbox: null,
        details: false,

        pending: {},
        seconds: 0,
        ticker: null,
        flusher: null,
        summary: null,
        reduced: false,
        copied: null,
        stepToken: 0,

        init() {
            this.reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
            this.flusher = setInterval(() => this.flush(), FLUSH_MS);
            this.ticker = setInterval(() => {
                if (this.playing && document.visibilityState === "visible") {
                    this.seconds++;
                }
            }, 1000);

            document.addEventListener("visibilitychange", () => {
                if (document.visibilityState === "hidden") {
                    this.flush(true);
                }
            });
            window.addEventListener("pagehide", () => this.flush(true));
            this.slideCycle = setInterval(() => this.cycleSlidePhotos(), SLIDE_PHOTO_MS);
        },

        destroy() {
            clearInterval(this.flusher);
            clearInterval(this.ticker);
            clearInterval(this.slideCycle);
            clearTimeout(this.tileCycle);
            clearTimeout(this.timer);
        },

        /**
         * On a full slide both pets' photos fade from one to the next, so every
         * angle gets a look; picking a photo by hand stops it for that slide.
         */
        cycleSlidePhotos() {
            if (this.phase !== "playing" || this.lightbox || !this.slide || !this.autoCycle) {
                return;
            }

            const slide = this.slide;

            this.nextPhotoWhenLoaded(this.lostPhotos, this.lostPhoto, "full", () => this.slide === slide && this.autoCycle, (position) => (this.lostPhoto = position));
            this.nextPhotoWhenLoaded(this.theirPhotos, this.theirPhoto, "full", () => this.slide === slide && this.autoCycle, (position) => (this.theirPhoto = position));
        },

        /**
         * Moves to the next photo only once it is loaded, so the change is
         * always a fade and never a blank frame or a pop-in.
         */
        nextPhotoWhenLoaded(photos, current, size, stillWanted, apply) {
            if ((photos?.length ?? 0) < 2) {
                return Promise.resolve();
            }

            const position = (current + 1) % photos.length;

            return this.loadImage(photos[position][size]).then(() => {
                if (stillWanted()) {
                    apply(position);
                }
            });
        },

        /**
         * How long each photo of a scanned tile stays up: never under a second,
         * whatever the speed.
         */
        get tilePhotoMs() {
            return Math.max(MIN_PHOTO_MS, TILE_PHOTO_MS / this.speed);
        },

        /**
         * Photos a scanned tile shows: fewer at higher speeds, so each one still
         * lives at least a second without stalling the scan.
         */
        get tilePhotosShown() {
            return Math.max(1, Math.ceil(TILE_PHOTOS_SHOWN / this.speed));
        },

        /**
         * The scanned montage tile fades through its photos while it is up.
         */
        restartTileCycle() {
            clearTimeout(this.tileCycle);
            this.tilePhoto = 0;
            const tile = this.tile;
            const photos = (tile?.photos ?? []).slice(0, this.tilePhotosShown);

            if (photos.length < 2) {
                return;
            }

            const step = () => {
                this.tileCycle = setTimeout(() => {
                    if (this.tile !== tile) {
                        return;
                    }

                    if (this.lightbox) {
                        step();
                        return;
                    }

                    this.nextPhotoWhenLoaded(photos, this.tilePhoto, "full", () => this.tile === tile, (position) => (this.tilePhoto = position)).then(() => {
                        if (this.tile === tile) {
                            step();
                        }
                    });
                }, this.tilePhotoMs);
            };

            step();
        },

        pickPhoto(side, position) {
            this.autoCycle = false;
            this.pause();
            side === "lost" ? (this.lostPhoto = position) : (this.theirPhoto = position);
        },

        get frame() {
            return this.frames[this.index] ?? null;
        },

        get slide() {
            return this.frame?.type === "slide" ? this.frame.items[0] : null;
        },

        get tile() {
            return this.frame?.type === "montage" ? this.frame.items[this.cursor] ?? null : null;
        },

        /**
         * Posts played so far, counting the scanner's place inside a montage.
         */
        get played() {
            const before = this.frames.slice(0, this.index).reduce((sum, frame) => sum + frame.items.length, 0);

            return Math.min(this.total, before + (this.frame?.type === "montage" ? this.cursor + 1 : 1));
        },

        get progress() {
            return this.total === 0 ? 0 : Math.min(100, Math.round((this.played * 100) / this.total));
        },

        get markers() {
            if (this.total === 0) {
                return [];
            }

            let passed = 0;

            return this.frames.flatMap((frame, index) => {
                const at = (passed * 100) / this.total;
                passed += frame.items.length;

                return frame.type === "slide" && frame.items[0].needs_decision
                    ? [{ index, at, done: this.isDecided(frame.items[0]) }]
                    : [];
            });
        },

        get theirPhotos() {
            return this.slide?.photos ?? [];
        },

        get lostPhotos() {
            return this.lost.photos ?? [];
        },

        async start(scope = "current", filter = "all") {
            this.generation++;
            this.loader = null;
            this.pause();
            this.scope = scope;
            this.filter = filter;
            this.slides = [];
            this.frames = [];
            this.total = 0;
            this.next = 0;
            this.index = 0;
            this.summary = null;
            this.phase = "playing";
            this.lostPhotos.forEach((photo) => this.loadImage(photo.full));

            await this.load();

            if (this.frames.length === 0) {
                this.finish();
                return;
            }

            this.enter();
            this.play();
        },

        /**
         * Fetches the next page of slides. A page already on its way (the
         * prefetch) is shared rather than skipped, so whoever needs it waits
         * for it instead of mistaking it for the end of the review.
         */
        load() {
            if (this.loader) {
                return this.loader;
            }

            if (this.next === null) {
                return Promise.resolve();
            }

            this.loading = true;
            this.error = null;
            const generation = this.generation;

            this.loader = window.axios
                .get(this.endpoints.slides, {
                    params: { scope: this.scope, filter: this.filter, offset: this.next, limit: this.pageSize },
                })
                .then(({ data }) => {
                    if (generation !== this.generation) {
                        return;
                    }

                    this.total = data.total;
                    this.next = data.next;
                    this.slides.push(...data.items);
                    this.appendFrames(data.items);
                    this.preload();
                })
                .catch(() => {
                    this.error = "No pudimos cargar los casos. Revisá tu conexión y tocá Seguir para reintentar.";
                    this.pause();
                })
                .finally(() => {
                    if (generation === this.generation) {
                        this.loading = false;
                        this.loader = null;
                    }
                });

            return this.loader;
        },

        /**
         * A full slide is one frame; consecutive montage posts of the same kind
         * share one, up to a screenful.
         */
        appendFrames(items) {
            for (const item of items) {
                const last = this.frames[this.frames.length - 1];

                if (!item.full && last?.type === "montage" && last.kind === item.kind && last.items.length < MONTAGE_MAX && last !== this.frame) {
                    last.items.push(item);
                    continue;
                }

                this.frames.push(item.full
                    ? { type: "slide", kind: item.kind, items: [item] }
                    : { type: "montage", kind: item.kind, items: [item] });
            }
        },

        enter() {
            this.cursor = 0;
            this.autoCycle = true;
            this.lostPhoto = this.preferredLostPhoto();
            this.theirPhoto = 0;
            this.lightbox = null;
            this.restartTileCycle();
            this.preload();

            if (this.frames.length - this.index <= PREFETCH_FRAMES) {
                this.load();
            }
        },

        preferredLostPhoto() {
            const best = this.slide?.best_lost_media_id;
            const at = this.lostPhotos.findIndex((photo) => photo.id === best);

            return at >= 0 ? at : 0;
        },

        /**
         * Starts loading, in the background, every photo the next steps will
         * show: the rest of the current grid and the next few frames, at the
         * sizes they appear in (thumbs for the grid, full for slides, the side
         * panel and the phone's large photo).
         */
        preload() {
            const urls = [];
            const tilePhotos = (item) => (item.photos ?? []).slice(0, TILE_PHOTOS_SHOWN).flatMap((photo) => [photo.full, photo.thumb]);

            if (this.frame?.type === "montage") {
                this.frame.items.slice(this.cursor, this.cursor + PRELOAD_TILES).forEach((item) => urls.push(...tilePhotos(item)));
            }

            for (const frame of this.frames.slice(this.index + 1, this.index + 1 + PRELOAD_FRAMES)) {
                if (frame.type === "slide") {
                    urls.push(...(frame.items[0].photos ?? []).map((photo) => photo.full));
                    continue;
                }

                frame.items.slice(0, PRELOAD_TILES).forEach((item) => urls.push(...tilePhotos(item)));
                frame.items.forEach((item) => item.photos?.[0] && urls.push(item.photos[0].thumb));
            }

            urls.forEach((url) => this.loadImage(url));
        },

        /**
         * One load per URL for the whole review; resolves once the image can be
         * drawn (or failed, which must never block the movie).
         */
        loadImage(url) {
            if (!url) {
                return Promise.resolve();
            }

            if (!imageLoads.has(url)) {
                imageLoads.set(url, new Promise((resolve) => {
                    const image = new Image();
                    image.onload = () => (image.decode ? image.decode().catch(() => {}).then(resolve) : resolve());
                    image.onerror = () => resolve();
                    image.src = url;
                }));
            }

            return imageLoads.get(url);
        },

        /**
         * Resolves when what the current step shows is loaded, or after a cap,
         * so the time on screen counts from when the photo is actually there.
         */
        whenOnScreen() {
            let urls = [];

            if (this.frame?.type === "slide") {
                urls = [this.lostPhotos[this.lostPhoto]?.full, this.theirPhotos[this.theirPhoto]?.full];
            } else if (this.tile) {
                urls = [this.tile.photos?.[0]?.thumb, this.tile.photos?.[0]?.full];
            }

            return Promise.race([
                Promise.all(urls.map((url) => this.loadImage(url))),
                new Promise((resolve) => setTimeout(resolve, MAX_IMAGE_WAIT_MS)),
            ]);
        },

        play() {
            if (this.phase !== "playing" || !this.frame) {
                return;
            }

            this.playing = true;
            this.schedule();
        },

        pause() {
            this.playing = false;
            this.stepToken++;
            clearTimeout(this.timer);
        },

        toggle() {
            this.playing ? this.pause() : this.play();
        },

        setSpeed(speed) {
            this.speed = speed;
            this.restartTileCycle();

            if (this.playing) {
                this.schedule();
            }
        },

        /**
         * Slides that need a human decision stop the movie until one is made.
         */
        schedule() {
            clearTimeout(this.timer);

            if (!this.playing || !this.frame) {
                return;
            }

            if (this.frame.type === "slide" && this.frame.items[0].needs_decision && !this.isDecided(this.frame.items[0])) {
                this.playing = false;
                return;
            }

            const token = ++this.stepToken;

            this.whenOnScreen().then(() => {
                if (token !== this.stepToken || !this.playing) {
                    return;
                }

                if (this.frame.type === "montage") {
                    const base = this.standsOut(this.tile) ? DWELL_STANDOUT_MS : DWELL_TILE_MS;
                    const dwell = Math.max(base / this.speed, Math.min(this.tile?.photos?.length ?? 0, this.tilePhotosShown) * this.tilePhotoMs);
                    this.timer = setTimeout(() => this.scan(), dwell);
                    return;
                }

                this.timer = setTimeout(() => this.forward(), DWELL_FULL_MS / this.speed);
            });
        },

        /**
         * The scanner leaves the current tile (now seen) for the next one, and
         * the next frame once the grid is done.
         */
        scan() {
            this.markItemSeen(this.tile);

            if (this.cursor < this.frame.items.length - 1) {
                this.cursor++;
                this.restartTileCycle();
                this.preload();
                this.schedule();
                return;
            }

            this.forward();
        },

        /**
         * Keeps the scanned thumbnail centred in the phone strip, scrolling the
         * strip sideways only so the page never jumps under the reader.
         */
        centerInStrip(element) {
            const strip = element.parentElement;

            if (!strip || strip.clientWidth === 0) {
                return;
            }

            strip.scrollTo({
                left: element.offsetLeft - strip.offsetLeft - (strip.clientWidth - element.clientWidth) / 2,
                behavior: this.reduced ? "auto" : "smooth",
            });
        },

        /**
         * A montage tile whose photos look more alike than the rest of its grid
         * (or alike outright) stays up longer, so the eye lingers where it pays.
         */
        standsOut(tile) {
            const level = tile?.similarity?.level;

            if (this.frame?.type !== "montage" || level === null || level === undefined) {
                return false;
            }

            const levels = this.frame.items.map((item) => item.similarity?.level).filter((value) => value !== null && value !== undefined);
            const average = levels.reduce((sum, value) => sum + value, 0) / levels.length;

            return level >= STANDOUT_LEVEL || level >= average + STANDOUT_MARGIN;
        },

        focusTile(position) {
            this.pause();
            this.cursor = position;
            this.restartTileCycle();
            this.markItemSeen(this.tile);
        },

        /**
         * Skipping ahead only counts what was on screen: the full slide, or the
         * montage tiles the scanner reached.
         */
        async forward() {
            this.markSeen(this.frame);

            if (this.index >= this.frames.length - 1) {
                await this.load();

                if (this.error) {
                    return;
                }

                if (this.index >= this.frames.length - 1) {
                    this.finish();
                    return;
                }
            }

            this.index++;
            this.enter();
            this.schedule();
        },

        back() {
            if (this.index === 0) {
                return;
            }

            this.pause();
            this.index--;
            this.enter();
        },

        jumpTo(index) {
            this.pause();
            this.index = Math.max(0, Math.min(index, this.frames.length - 1));
            this.enter();
        },

        async nextDecision() {
            this.pause();
            this.markSeen(this.frame);

            for (;;) {
                const at = this.frames.findIndex((frame, index) => index > this.index
                    && frame.type === "slide" && frame.items[0].needs_decision && !this.isDecided(frame.items[0]));

                if (at >= 0) {
                    this.index = at;
                    this.enter();
                    return;
                }

                if (this.next === null) {
                    this.finish();
                    return;
                }

                await this.load();

                if (this.error) {
                    return;
                }
            }
        },

        isDecided(item) {
            return item.decision === "discarded" || item.decision === "spared";
        },

        markSeen(frame) {
            const reached = frame?.type === "montage" ? frame.items.slice(0, this.cursor + 1) : frame?.items ?? [];

            reached.forEach((item) => this.markItemSeen(item));
        },

        markItemSeen(item) {
            if (item && !item.decision) {
                this.decide(item, "seen");
                this.pending[item.id] = "seen";
            }
        },

        /**
         * Changes one slide's decision and keeps the HUD score in step: reviewed,
         * waiting for a decision and spared, the same rules the server counts by.
         */
        decide(item, decision) {
            const before = this.tally(item);
            item.decision = decision;
            const after = this.tally(item);

            this.hud.reviewed += after.reviewed - before.reviewed;
            this.hud.pending_decisions += after.pending - before.pending;
            this.hud.spared += after.spared - before.spared;
        },

        tally(item) {
            const decided = this.isDecided(item);

            return {
                reviewed: decided || (!item.needs_decision && item.decision) ? 1 : 0,
                pending: item.needs_decision && !decided ? 1 : 0,
                spared: item.decision === "spared" ? 1 : 0,
            };
        },

        get coverage() {
            return this.hud.total === 0 ? 0 : Math.floor((this.hud.reviewed * 100) / this.hud.total);
        },

        discard() {
            const item = this.slide;

            if (!item) {
                return;
            }

            this.decide(item, "discarded");
            this.pending[item.id] = "discarded";
            this.playing = true;
            this.forward();
        },

        async spare() {
            const item = this.slide;

            if (!item) {
                return;
            }

            const url = this.endpoints.spare.replace("__ITEM__", item.id);
            const was = item.decision;

            try {
                if (item.decision === "spared") {
                    this.decide(item, "seen");
                    await window.axios.delete(url);
                } else {
                    this.decide(item, "spared");
                    delete this.pending[item.id];
                    await window.axios.post(url);
                }
            } catch (e) {
                this.decide(item, was);
                this.error = "No pudimos guardar el reservado. Probá de nuevo.";
            }
        },

        flush(leaving = false) {
            const marks = Object.entries(this.pending).map(([id, decision]) => ({ id: Number(id), decision }));
            const seconds = this.seconds;

            if (marks.length === 0 && seconds === 0) {
                return;
            }

            this.pending = {};
            this.seconds = 0;
            const body = { marks, seconds };

            if (leaving) {
                fetch(this.endpoints.marks, {
                    method: "POST",
                    keepalive: true,
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content ?? "",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    body: JSON.stringify(body),
                });
                return;
            }

            window.axios.post(this.endpoints.marks, body).catch(() => {
                for (const mark of marks) {
                    this.pending[mark.id] ??= mark.decision;
                }
                this.seconds += seconds;
            });
        },

        async finish() {
            this.pause();
            this.phase = "summary";
            this.flush();

            try {
                const { data } = await window.axios.get(this.endpoints.summary);
                this.summary = data;
                this.hud = { ...this.hud, ...data };
            } catch (e) {
                this.summary = null;
            }
        },

        replay(scope = this.scope, filter = "all") {
            this.start(scope, filter);
        },

        showPhoto(side, step) {
            this.pause();
            this.autoCycle = false;

            if (side === "lost") {
                const count = this.lostPhotos.length;
                this.lostPhoto = count ? (this.lostPhoto + step + count) % count : 0;
            } else {
                const count = this.theirPhotos.length;
                this.theirPhoto = count ? (this.theirPhoto + step + count) % count : 0;
            }
        },

        openLightbox() {
            this.pause();
            this.lightbox = true;
        },

        onKey(event) {
            if (this.phase !== "playing" || event.target.closest("input, textarea, select")) {
                return;
            }

            const actions = {
                " ": () => this.toggle(),
                ArrowRight: () => this.forward(),
                ArrowLeft: () => this.back(),
                r: () => this.spare(),
                R: () => this.spare(),
                d: () => this.slide?.needs_decision && this.discard(),
                D: () => this.slide?.needs_decision && this.discard(),
                Escape: () => (this.lightbox = null),
            };

            if (actions[event.key]) {
                event.preventDefault();
                actions[event.key]();
            }
        },

        /**
         * Copies an MMN (or MMS/MMA) so the family can quote it when sharing or asking.
         */
        async copy(reference) {
            if (!reference) {
                return;
            }

            try {
                await navigator.clipboard.writeText(reference);
                this.copied = reference;
                setTimeout(() => {
                    if (this.copied === reference) {
                        this.copied = null;
                    }
                }, 1500);
            } catch (e) {
                this.copied = null;
            }
        },

        duration(seconds) {
            const minutes = Math.round((seconds ?? 0) / 60);

            return minutes < 1 ? "menos de un minuto" : minutes === 1 ? "1 minuto" : `${minutes} minutos`;
        },

        reasonCount(code) {
            return this.summary?.by_reason?.[code] ?? 0;
        },
    }));
});
