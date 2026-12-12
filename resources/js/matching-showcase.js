/**
 * "Así buscamos" on /como-funciona: replays a frozen snapshot of how one real
 * lost case was narrowed down. Posts drop into the board day by day, then each
 * stage greys out and discards the posts it rules out while the rest regroup,
 * until only the photo look-alikes are left around the lost pet.
 *
 * Throughout, posts that were already up when the lost post was published are
 * told apart from the ones that arrived later and were crossed as they came.
 *
 * Hovering a post pauses the replay and opens its card; clicking pins the card
 * until it is closed. The timeline holds briefly on the loss, the publication
 * and each look-alike's arrival, and community votes on a post's comparison
 * float up (green) or down (red) as the timeline reaches the moment they came.
 *
 * Everything comes from the snapshot embedded in the page; nothing is fetched.
 * Tiles are absolutely positioned and moved with transforms only, so the
 * browser can animate ~150 of them on the GPU.
 */
const STAGE_PAUSE_MS = 3000;
const REJECT_MS = 550;
const TIMELINE_MS = 11000;
const METER_MS = 1600;
const EVENT_HOLD_MS = 1500;
const VOTE_FLOAT_MS = 1600;
const CARD_WIDTH = 232;
const SEARCH_PROBE_MS = 950;
const SEARCH_MAX_PROBES = 6;

const GOLDEN_ANGLE = Math.PI * (3 - Math.sqrt(5));
const MOTION_OPT_IN_KEY = "matching-showcase:motion";

/**
 * Whether this viewer asked to play the animation even though their device
 * prefers reduced motion (Android's "remove animations", battery savers).
 */
const optedIntoMotion = () => {
    try {
        return localStorage.getItem(MOTION_OPT_IN_KEY) === "1";
    } catch (e) {
        return false;
    }
};

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const nextFrame = () => new Promise((resolve) => requestAnimationFrame(resolve));

const seeded = (seed) => {
    let value = seed % 2147483647 || 1;

    return () => {
        value = (value * 16807) % 2147483647;

        return (value - 1) / 2147483646;
    };
};

const numberFormat = new Intl.NumberFormat("es-AR");
const formatNumber = (number) => numberFormat.format(number);
const dateFormat = new Intl.DateTimeFormat("es-AR", { day: "numeric", month: "short" });

/**
 * Phones draw fewer posts: bigger tiles to tap, a fraction of the photos to
 * download, decode and move.
 */
const SMALL_SCREEN_PX = 640;
const SMALL_SCREEN_TILES = 60;

const isSmallScreen = () => window.innerWidth < SMALL_SCREEN_PX;

/**
 * A smaller board that keeps every look-alike and each stage's share of the
 * discarded posts, at least one per stage. Picks are spread evenly through
 * each stage's posts, so their days stay spread across the timeline too.
 * Counters keep reading the snapshot's real numbers.
 */
const sampleTiles = (tiles, limit) => {
    if (tiles.length <= limit) {
        return tiles;
    }

    const kept = tiles.filter((tile) => tile.f !== null);
    const buckets = new Map();

    tiles.filter((tile) => tile.f === null).forEach((tile) => {
        const key = tile.o ?? "kept";
        buckets.set(key, [...(buckets.get(key) ?? []), tile]);
    });

    const rest = tiles.length - kept.length;
    const slots = Math.max(buckets.size, limit - kept.length);

    buckets.forEach((bucket) => {
        const quota = Math.min(bucket.length, Math.max(1, Math.round((bucket.length / rest) * slots)));

        for (let i = 0; i < quota; i++) {
            kept.push(bucket[Math.floor((i * bucket.length) / quota)]);
        }
    });

    return tiles.filter((tile) => kept.includes(tile));
};

document.addEventListener("alpine:init", () => {
    window.Alpine.data("matchingShowcase", (showcases) => ({
        showcases,
        index: 0,
        tiles: [],
        width: 0,
        height: 0,
        armed: false,
        playing: false,
        done: false,
        reduced: false,
        caption: "",
        stageKey: null,
        dayLabel: "",
        counter: 0,
        showArea: false,
        run: 0,
        searching: false,
        timelineOn: false,
        clock: 0,
        counterAfter: 0,
        dayCursor: 0,
        hovered: null,
        pinned: null,
        eventLabel: "",
        eventTone: "",
        fxSeq: 0,

        get current() {
            return this.showcases[this.index];
        },

        /**
         * The replay stands still while someone looks at a post.
         */
        get paused() {
            return this.hovered !== null || this.pinned !== null;
        },

        get detail() {
            return this.pinned ?? this.hovered;
        },

        /**
         * The card sits beside the post it describes, on whichever side has
         * room, and never leaves the board.
         */
        get cardStyle() {
            const tile = this.detail;

            if (!tile || isSmallScreen()) {
                return "";
            }

            const cx = this.width / 2 + tile.tx;
            const cy = this.height / 2 + tile.ty;
            const gap = tile.size / 2 + 12;
            const width = Math.min(CARD_WIDTH, this.width - 16);
            let left = cx + gap + width > this.width - 8 ? cx - gap - width : cx + gap;
            left = Math.max(8, Math.min(this.width - width - 8, left));
            const top = Math.max(8, Math.min(this.height - 230, cy - 70));

            return `left:${left}px;top:${top}px;width:${width}px`;
        },

        get radiusPx() {
            return Math.min(this.width, this.height) * 0.36;
        },

        /**
         * Half the lost pet's photo at the centre of the board plus its ring,
         * the space the geography layout keeps clear.
         */
        get hasArrivals() {
            return Array.isArray(this.current.per_day_after);
        },

        get publishedDay() {
            return this.current.lost.published_day ?? null;
        },

        /**
         * The loss and the publication usually fall within a day or two:
         * then a single label names both.
         */
        get publishedNearLoss() {
            const { start_day: start, end_day: end } = this.current.window;

            return this.publishedDay !== null && Math.abs(this.publishedDay) < (end - start + 1) * 0.08;
        },

        get hubPx() {
            return (this.width >= 640 ? 40 : 32) + 10;
        },

        /**
         * Week marks on the timeline, counted from the day of the loss.
         *
         * @returns {Array<{day: number, label: string}>}
         */
        get timelineTicks() {
            const { start_day: start, end_day: end } = this.current.window;
            const ticks = [];

            for (let day = Math.ceil(start / 7) * 7; day <= end; day += 7) {
                const nearMarker = Math.abs(day) < 3 || (this.publishedDay !== null && Math.abs(day - this.publishedDay) < 3);

                if (!nearMarker) {
                    ticks.push({ day, label: `${day > 0 ? "+" : ""}${day / 7} sem` });
                }
            }

            return ticks;
        },

        init() {
            this.reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches && !optedIntoMotion();
            this.measure();
            this.reset();

            new ResizeObserver(() => {
                this.measure();
                this.relayout();
            }).observe(this.$refs.board);

            const armObserver = new IntersectionObserver(([entry]) => {
                if (entry.isIntersecting) {
                    this.armed = true;
                    armObserver.disconnect();
                }
            }, { rootMargin: "800px 0px" });
            armObserver.observe(this.$el);

            const playObserver = new IntersectionObserver(([entry]) => {
                if (entry.isIntersecting) {
                    playObserver.disconnect();
                    this.play();
                }
            }, { threshold: 0.35 });
            playObserver.observe(this.$refs.board);
        },

        measure() {
            const box = this.$refs.board.getBoundingClientRect();
            this.width = box.width;
            this.height = box.height;
        },

        reset() {
            this.run++;
            this.done = false;
            this.playing = false;
            this.showArea = false;
            this.stageKey = null;
            this.caption = "";
            this.dayLabel = "";
            this.counter = 0;
            this.counterAfter = 0;
            this.searching = false;
            this.timelineOn = false;
            this.clock = this.current.window.start_day;
            this.dayCursor = this.current.window.start_day - 1;
            this.hovered = null;
            this.pinned = null;
            this.eventLabel = "";
            this.eventTone = "";

            const source = isSmallScreen() ? sampleTiles(this.current.tiles, SMALL_SCREEN_TILES) : this.current.tiles;
            const random = seeded(source.length * 7919 + this.index + 1);

            this.tiles = source.map((tile, id) => ({
                ...tile,
                id,
                state: "hidden",
                tx: (random() - 0.5) * this.width * 0.9,
                ty: (random() - 0.5) * this.height * 0.66 - this.height * 0.08,
                size: this.tileSize(source.length),
                layout: "scatter",
                meter: null,
                meterFill: 0,
                glow: false,
                probe: false,
                spot: false,
                load: false,
                u: tile.u ?? [],
                voted: 0,
                up: 0,
                down: 0,
                fx: [],
            }));
        },

        tileSize(count) {
            const base = Math.sqrt((this.width * this.height * 0.36) / Math.max(count, 1));

            return Math.max(24, Math.min(88, base));
        },

        /**
         * Sunflower layout: the survivors gather into a round cluster whose
         * size follows how many are left.
         */
        cluster(tiles) {
            const size = this.tileSize(tiles.length * 1.6);
            const spread = (Math.min(this.width, this.height) * 0.42) / Math.sqrt(Math.max(tiles.length, 1));

            tiles.forEach((tile, i) => {
                const r = spread * Math.sqrt(i + 0.5);
                tile.tx = Math.cos(i * GOLDEN_ANGLE) * r;
                tile.ty = Math.sin(i * GOLDEN_ANGLE) * r;
                tile.size = size;
                tile.layout = "cluster";
            });
        },

        /**
         * Each post sits in its real direction from the loss. Distances inside
         * the search area are stretched out from the centre so nothing hides
         * behind the lost pet's photo, the area's edge stays at the radius, and
         * a few separation passes pull apart posts that landed on the same spot.
         */
        geography(tiles) {
            const size = Math.max(24, Math.min(60, this.tileSize(tiles.length * 2)));
            const limit = 1.45;
            const inner = Math.min(this.hubPx + size * 0.75, this.radiusPx * 0.8);

            tiles.forEach((tile, i) => {
                const distance = Math.min(Math.hypot(tile.x, tile.y), limit);
                const angle = distance > 0.001 ? Math.atan2(tile.y, tile.x) : i * GOLDEN_ANGLE;
                const r = distance <= 1
                    ? inner + distance * (this.radiusPx - inner)
                    : this.radiusPx * distance;

                tile.tx = Math.cos(angle) * r;
                tile.ty = Math.sin(angle) * r;
                tile.size = size;
                tile.layout = "geo";
            });

            this.separate(tiles, size * 0.9, inner);
        },

        /**
         * Pushes overlapping tiles apart while keeping them off the centre and
         * inside the board.
         */
        separate(tiles, gap, inner) {
            const maxX = this.width / 2 - tiles[0]?.size / 2 - 4;
            const maxY = this.height / 2 - tiles[0]?.size / 2 - 4;

            for (let pass = 0; pass < 20; pass++) {
                let moved = false;

                for (let i = 0; i < tiles.length; i++) {
                    for (let j = i + 1; j < tiles.length; j++) {
                        const a = tiles[i];
                        const b = tiles[j];
                        let dx = b.tx - a.tx;
                        let dy = b.ty - a.ty;
                        let distance = Math.hypot(dx, dy);

                        if (distance >= gap) {
                            continue;
                        }

                        if (distance < 0.01) {
                            dx = Math.cos(j * GOLDEN_ANGLE);
                            dy = Math.sin(j * GOLDEN_ANGLE);
                            distance = 1;
                        }

                        const push = (gap - distance) / 2 / distance;
                        a.tx -= dx * push;
                        a.ty -= dy * push;
                        b.tx += dx * push;
                        b.ty += dy * push;
                        moved = true;
                    }
                }

                tiles.forEach((tile) => {
                    const r = Math.hypot(tile.tx, tile.ty);

                    if (r < inner) {
                        const scale = inner / Math.max(r, 0.01);
                        tile.tx = r < 0.01 ? inner : tile.tx * scale;
                        tile.ty = r < 0.01 ? 0 : tile.ty * scale;
                    }

                    tile.tx = Math.max(-maxX, Math.min(maxX, tile.tx));
                    tile.ty = Math.max(-maxY, Math.min(maxY, tile.ty));
                });

                if (!moved) {
                    return;
                }
            }
        },

        ring(tiles) {
            const finalists = tiles.filter((tile) => tile.f !== null).sort((a, b) => a.f - b.f);
            const others = tiles.filter((tile) => tile.f === null);
            const size = Math.max(52, Math.min(120, Math.min(this.width, this.height) / 3.8));
            const radius = Math.min(this.width, this.height) * 0.3;

            finalists.forEach((tile, i) => {
                const angle = -Math.PI / 2 + (i * 2 * Math.PI) / Math.max(finalists.length, 1);
                tile.tx = Math.cos(angle) * radius;
                tile.ty = Math.sin(angle) * radius;
                tile.size = size;
                tile.state = "final";
                tile.layout = "ring";
            });

            others.forEach((tile, i) => {
                const angle = (i * 2 * Math.PI) / Math.max(others.length, 1);
                tile.tx = Math.cos(angle) * radius * 1.45;
                tile.ty = Math.sin(angle) * radius * 1.45;
                tile.size = size * 0.45;
                tile.layout = "ring";
            });
        },

        relayout() {
            const alive = this.tiles.filter((tile) => tile.state === "shown" || tile.state === "final");

            if (alive.length === 0) {
                return;
            }

            const layout = alive[0].layout;

            if (layout === "cluster") {
                this.cluster(alive);
            } else if (layout === "geo") {
                this.geography(alive);
            } else if (layout === "ring") {
                this.ring(alive);
            }
        },

        tileStyle(tile) {
            const scale = tile.state === "hidden" ? 0.6 : tile.state === "out" ? 0.35 : 1;
            const drop = tile.state === "hidden" ? -40 : tile.state === "out" ? 50 : 0;

            return `width:${tile.size}px;height:${tile.size}px;`
                + `transform:translate(${tile.tx - tile.size / 2}px, ${tile.ty - tile.size / 2 + drop}px) scale(${scale});`;
        },

        async play() {
            if (this.reduced || this.playing) {
                return;
            }

            const run = this.run;
            const alive = () => run === this.run;
            this.playing = true;
            this.armed = true;

            await this.timeline(alive);

            for (const stage of this.current.stages.slice(1)) {
                if (!alive()) {
                    return;
                }

                await this.applyStage(stage, alive);
            }

            if (!alive()) {
                return;
            }

            if (this.current.finalists.length === 0) {
                this.done = true;
                this.playing = false;

                if (this.current.searching) {
                    this.searchLoop(alive);
                }

                return;
            }

            this.ring(this.tiles.filter((tile) => tile.state === "shown"));
            this.stageKey = "final";
            await this.wait(1200, alive);

            if (alive()) {
                this.done = true;
                this.playing = false;
            }
        },

        /**
         * No look-alike yet and the case is still open: keep the board alive.
         * Posts drift into the search area, get scored and are let go, the way
         * every new post is crossed with the case as it comes in. The posts are
         * the snapshot's own; the loop pauses while the tab is hidden.
         */
        async searchLoop(alive) {
            this.searching = true;
            this.stageKey = "searching";
            this.showArea = true;
            this.dayLabel = "Búsqueda en curso";
            this.caption = `Seguimos buscando: cada publicación nueva se compara con ${this.current.lost.name} apenas aparece.`;

            const pool = this.tiles.filter((tile) => tile.o !== null);

            if (pool.length === 0) {
                return;
            }

            let next = 0;

            while (alive()) {
                if (!document.hidden && pool.filter((tile) => tile.state !== "out").length < SEARCH_MAX_PROBES) {
                    this.probe(pool[next % pool.length], alive);
                    next++;
                }

                await sleep(SEARCH_PROBE_MS);
            }
        },

        async probe(tile, alive) {
            const outer = Math.random() * Math.PI * 2;
            const inner = Math.random() * Math.PI * 2;
            const depth = 0.25 + Math.random() * 0.6;

            tile.meter = null;
            tile.probe = true;
            tile.state = "hidden";
            tile.size = Math.max(28, Math.min(56, this.tileSize(30)));
            tile.tx = Math.cos(outer) * this.radiusPx * 1.7;
            tile.ty = Math.sin(outer) * this.radiusPx * 1.7;
            await sleep(60);

            tile.state = "shown";
            tile.tx = Math.cos(inner) * this.radiusPx * depth;
            tile.ty = Math.sin(inner) * this.radiusPx * depth;
            await sleep(800);

            if (!alive()) {
                return;
            }

            this.fillMeter(tile, 10 + Math.random() * 45, false);
            await sleep(METER_MS);
            tile.state = "rejecting";
            await sleep(REJECT_MS);
            tile.state = "out";
            tile.meter = null;
        },

        /**
         * A bar under the tile that fills to its score: green when it passes,
         * red when it does not. Never a number.
         */
        fillMeter(tile, value, passes) {
            tile.meterFill = 0;
            tile.meter = passes ? "pass" : "fail";
            requestAnimationFrame(() => {
                tile.meterFill = Math.max(4, Math.min(100, value));
            });
        },

        /**
         * Sweeps a playhead across the window in real time, frame by frame:
         * posts land on the board as their day passes, the counter grows
         * within each day, and the clock reads to the hour.
         */
        async timeline(alive) {
            const { start_day: start, end_day: end } = this.current.window;
            const perDay = this.current.per_day;
            const days = end - start + 1;
            const perDayAfter = this.current.per_day_after ?? [];
            const before = [0];
            const beforeAfter = [0];

            perDay.forEach((count, i) => {
                before.push(before[i] + count);
                beforeAfter.push(beforeAfter[i] + (perDayAfter[i] ?? 0));
            });

            const published = this.publishedDay;
            let announced = published === null || !this.current.arrival_captions;

            this.stageKey = "universe";
            this.caption = this.current.stages[0].caption;
            this.clock = start;
            this.timelineOn = true;

            let revealed = start - 1;
            let labelledHour = null;
            const lookahead = Math.max(1, Math.ceil(days * 0.06));
            const events = this.timelineEvents();
            const voters = this.tiles.filter((tile) => tile.u.length > 0);
            let nextEvent = 0;
            let holding = null;

            await new Promise((resolve) => {
                let elapsed = 0;
                let holdLeft = 0;
                let last = null;

                const frame = (now) => {
                    if (!alive()) {
                        resolve();

                        return;
                    }

                    const step = last === null ? 0 : Math.min(now - last, 100);
                    last = now;

                    if (!this.paused) {
                        if (holdLeft > 0) {
                            holdLeft -= step;

                            if (holdLeft <= 0) {
                                this.endHold(holding);
                                holding = null;
                            }
                        } else {
                            elapsed += step;
                        }
                    }

                    let progress = Math.min(1, elapsed / TIMELINE_MS);
                    const event = events[nextEvent];

                    if (holdLeft <= 0 && event && start + progress * days >= event.day) {
                        nextEvent++;
                        holding = event;
                        holdLeft = EVENT_HOLD_MS;
                        elapsed = ((event.day - start) / days) * TIMELINE_MS;
                        progress = Math.min(1, elapsed / TIMELINE_MS);
                        this.eventLabel = event.label;
                        this.eventTone = event.tone;
                        event.tiles.forEach((tile) => {
                            tile.spot = true;
                        });
                    }

                    this.clock = Math.min(start + progress * days, end + 0.999);

                    const day = Math.floor(this.clock);
                    const index = day - start;
                    const share = this.clock - day;
                    const hour = Math.floor(this.clock * 24);
                    this.counter = Math.round(before[index] + (perDay[index] ?? 0) * share);
                    this.counterAfter = Math.min(this.counter, Math.round(beforeAfter[index] + (perDayAfter[index] ?? 0) * share));

                    if (hour !== labelledHour) {
                        labelledHour = hour;
                        this.dayLabel = this.clockLabel(this.clock);
                    }

                    if (!announced && this.clock >= published) {
                        announced = true;
                        this.caption = this.current.arrival_captions.published;
                    }

                    if (day !== revealed) {
                        revealed = day;
                        this.dayCursor = day;
                        this.tiles.forEach((tile) => {
                            if (!tile.load && tile.d <= day + lookahead) {
                                tile.load = true;
                            }

                            if (tile.state === "hidden" && tile.d <= day) {
                                tile.state = "shown";
                            }
                        });
                    }

                    voters.forEach((tile) => this.castVotes(tile, this.clock, end));

                    if (progress < 1 || holdLeft > 0) {
                        requestAnimationFrame(frame);
                    } else {
                        resolve();
                    }
                };

                requestAnimationFrame(frame);
            });

            this.endHold(holding);

            if (!alive()) {
                return;
            }

            this.counter = this.current.counts.universe;
            this.counterAfter = this.current.counts_after?.universe ?? 0;
            this.dayCursor = end;
            this.tiles.forEach((tile) => {
                tile.load = true;
                tile.state = "shown";
            });

            if (this.current.arrival_captions) {
                await this.wait(STAGE_PAUSE_MS, alive);

                if (!alive()) {
                    return;
                }

                this.caption = this.current.arrival_captions.summary;
                await this.wait(STAGE_PAUSE_MS + 600, alive);
            } else {
                await this.wait(900, alive);
            }

            this.timelineOn = false;
        },

        /**
         * Moments the timeline holds on: the loss, the publication of the case
         * and the day each look-alike landed. Moments on the same day share one
         * hold.
         *
         * @returns {Array<{day: number, label: string, tone: string, tiles: Array}>}
         */
        timelineEvents() {
            const { start_day: start, end_day: end } = this.current.window;
            const events = [];

            if (start <= 0) {
                events.push({
                    day: 0,
                    label: this.publishedNearLoss ? "Se perdió y se publicó el caso" : "Se perdió",
                    tone: "loss",
                    tiles: [],
                });
            }

            if (this.publishedDay !== null && !this.publishedNearLoss && this.publishedDay >= start && this.publishedDay <= end + 1) {
                events.push({ day: this.publishedDay, label: "Se publicó el caso", tone: "published", tiles: [] });
            }

            this.tiles
                .filter((tile) => tile.f !== null && tile.d <= end)
                .forEach((tile) => {
                    const day = Math.max(tile.d, start) + 0.05;
                    const sameDay = events.find((event) => event.tone === "finalist" && Math.abs(event.day - day) < 1);

                    if (sameDay) {
                        sameDay.tiles.push(tile);
                        sameDay.label = "Aparecen publicaciones muy parecidas";
                    } else {
                        events.push({ day, label: tile.k === "seen" ? "Alguien ve una mascota muy parecida" : "Alguien encuentra una mascota muy parecida", tone: "finalist", tiles: [tile] });
                    }
                });

            return events.sort((a, b) => a.day - b.day);
        },

        endHold(event) {
            this.eventLabel = "";
            this.eventTone = "";
            event?.tiles.forEach((tile) => {
                tile.spot = false;
            });
        },

        /**
         * Floats a triangle off the post for each vote the timeline has just
         * passed. Votes cast after the window are let out on its last day.
         */
        castVotes(tile, clock, end) {
            while (tile.voted < tile.u.length) {
                const [day, sign] = tile.u[tile.voted];

                if (Math.min(Math.max(day, tile.d), end + 0.99) > clock) {
                    return;
                }

                tile.voted++;

                if (sign > 0) {
                    tile.up++;
                } else {
                    tile.down++;
                }

                const id = ++this.fxSeq;
                tile.fx.push({ id, up: sign > 0, dx: ((id * 37) % 21) - 10 });
                setTimeout(() => {
                    tile.fx = tile.fx.filter((fx) => fx.id !== id);
                }, VOTE_FLOAT_MS);
            }
        },

        /**
         * Like sleep, but only counts time while the replay is not paused.
         */
        async wait(ms, alive) {
            let left = ms;
            let last = performance.now();

            while (left > 0) {
                await nextFrame();

                if (!alive()) {
                    return;
                }

                const now = performance.now();

                if (!this.paused) {
                    left -= Math.min(now - last, 100);
                }

                last = now;
            }
        },

        hover(tile) {
            if (tile.state === "shown" || tile.state === "final" || tile.state === "rejecting") {
                this.hovered = tile;
            }
        },

        unhover(tile) {
            if (this.hovered?.id === tile.id) {
                this.hovered = null;
            }
        },

        pin(tile) {
            if (this.pinned?.id === tile.id) {
                this.unpin();

                return;
            }

            this.pinned = tile;
        },

        unpin() {
            this.pinned = null;
            this.hovered = null;
        },

        /**
         * What stopped a post, in the words of the stage chips.
         */
        outcome(tile) {
            if (tile.f !== null) {
                return "Una de las más parecidas";
            }

            if (tile.o === null) {
                return "Pasó todos los filtros";
            }

            const stage = this.current.stages.find((candidate) => candidate.key === tile.o);

            return `Descartada en: ${stage?.label ?? tile.o}`;
        },

        /**
         * "~4 km" from the snapshot's snapped position; positions are capped at
         * three times the radius.
         */
        distanceLabel(tile) {
            if (tile.x === undefined || tile.y === undefined) {
                return "—";
            }

            const radius = this.current.radius_km;

            if (Math.abs(tile.x) >= 3 || Math.abs(tile.y) >= 3) {
                return `más de ${formatNumber(radius * 3)} km`;
            }

            return `~${formatNumber(Math.max(1, Math.round(Math.hypot(tile.x, tile.y) * radius)))} km`;
        },

        dayDate(day) {
            const relative = day < 0 ? `${-day} ${day === -1 ? "día" : "días"} antes` : `Día ${day + 1}`;

            if (!this.current.lost.date) {
                return relative;
            }

            const [year, month, date] = this.current.lost.date.split("-").map(Number);

            return `${relative} · ${dateFormat.format(new Date(year, month - 1, date + day))}`;
        },

        detailUrl(tile) {
            return tile.f === null ? null : (this.current.finalists[tile.f]?.url ?? null);
        },

        /**
         * "Día 12 · 14:00 · 23 mar" for a fractional day relative to the loss.
         * The calendar date only shows on snapshots that carry the loss date.
         */
        clockLabel(clock) {
            const day = Math.floor(clock);
            const hour = String(Math.floor((clock - day) * 24)).padStart(2, "0");
            const relative = day < 0 ? `${-day} ${day === -1 ? "día" : "días"} antes` : `Día ${day + 1}`;
            const parts = [relative, `${hour}:00`];

            if (this.current.lost.date) {
                const [year, month, date] = this.current.lost.date.split("-").map(Number);
                parts.push(dateFormat.format(new Date(year, month - 1, date + day)));
            }

            return parts.join(" · ");
        },

        timelinePct(day) {
            const { start_day: start, end_day: end } = this.current.window;

            return `${((day - start) / (end - start + 1)) * 100}%`;
        },

        async applyStage(stage, alive) {
            this.stageKey = stage.key;
            this.caption = stage.caption;
            this.dayLabel = "";

            if (stage.key === "radius") {
                this.showArea = true;
                this.geography(this.tiles.filter((tile) => tile.state === "shown"));
                await this.wait(1400, alive);

                if (!alive()) {
                    return;
                }
            }

            const scored = { look: "v", traits: "t", photo: "s" }[stage.key];

            if (stage.key === "look") {
                await this.showLooks(alive);

                return;
            }

            if (scored) {
                this.tiles
                    .filter((tile) => tile.state === "shown" && tile[scored] !== undefined)
                    .forEach((tile) => this.fillMeter(tile, tile[scored] ?? 0, tile.o !== stage.key));
                await this.wait(METER_MS, alive);

                if (!alive()) {
                    return;
                }
            }

            const rejected = this.tiles.filter((tile) => tile.o === stage.key);
            rejected.forEach((tile) => {
                tile.state = "rejecting";
            });

            await this.wait(REJECT_MS, alive);

            if (!alive()) {
                return;
            }

            rejected.forEach((tile) => {
                tile.state = "out";
                tile.meter = null;
            });
            this.counter = stage.survivors;
            this.counterAfter = this.current.counts_after?.[stage.key] ?? 0;

            const survivors = this.tiles.filter((tile) => tile.state === "shown");

            if (this.showArea) {
                this.geography(survivors);
            } else {
                this.cluster(survivors);
            }

            await this.wait(STAGE_PAUSE_MS, alive);

            if (scored) {
                survivors.forEach((tile) => {
                    tile.meter = null;
                });
            }
        },

        /**
         * "If we only looked at the photos": every same-species post with a
         * photo score gets its bar, the look-alikes glow wherever they are, and
         * nothing is discarded yet. The filters that follow show how many of
         * them could never be the lost pet.
         */
        async showLooks(alive) {
            const threshold = this.current.look_threshold ?? 70;
            const scored = this.tiles.filter((tile) => tile.state === "shown" && tile.v !== null && tile.v !== undefined);

            scored.forEach((tile) => this.fillMeter(tile, tile.v, tile.v >= threshold));
            await this.wait(METER_MS, alive);

            if (!alive()) {
                return;
            }

            scored.filter((tile) => tile.v >= threshold).forEach((tile) => {
                tile.glow = true;
            });
            await this.wait(STAGE_PAUSE_MS, alive);

            scored.forEach((tile) => {
                tile.glow = false;
                tile.meter = null;
            });
        },

        /**
         * The still version offers the animation anyway; the choice is kept
         * on this device.
         */
        playAnyway() {
            try {
                localStorage.setItem(MOTION_OPT_IN_KEY, "1");
            } catch (e) {
                // Plays this time only.
            }

            this.reduced = false;
            this.$nextTick(() => {
                this.measure();
                this.reset();
                this.play();
            });
        },

        replay() {
            this.reset();
            this.$nextTick(() => this.play());
        },

        next() {
            this.index = (this.index + 1) % this.showcases.length;
            this.replay();
        },

        format(number) {
            return formatNumber(number);
        },

        stageWidth(stage) {
            const universe = Math.max(this.current.counts.universe, 1);

            return `${Math.max(2, (Math.log10(stage.survivors + 1) / Math.log10(universe + 1)) * 100)}%`;
        },

        /**
         * The part of a day's bar made of posts that arrived after the lost
         * post went up.
         */
        dayAfterShare(i) {
            const count = this.current.per_day[i] ?? 0;

            return count === 0 ? "0%" : `${((this.current.per_day_after?.[i] ?? 0) / count) * 100}%`;
        },

        stageAfter(stage) {
            return this.current.counts_after?.[stage.key === "look" ? "species" : stage.key] ?? 0;
        },

        dayBarHeight(count) {
            const max = Math.max(...this.current.per_day, 1);

            return `${Math.max(4, (count / max) * 100)}%`;
        },
    }));
});
