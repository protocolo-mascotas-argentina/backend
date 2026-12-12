import Alpine from "alpinejs";
import { loadState, saveState, defaultSettings } from "./store.js";
import { lookup, fetchUpdates, fetchVersion, sendHeartbeat } from "./api.js";

window.Alpine = Alpine;

window.seguimiento = function () {
    return {
        // bootstrap data
        isAuth: false,
        userName: null,
        buildHash: "",
        directFollowMmn: null,

        // ui state
        view: "dashboard",
        selectedNoMatchMmn: null,
        adding: false,
        addInput: "",
        addError: "",
        polling: false,
        canInstall: false,
        installMode: null, // 'prompt' | 'ios' | 'firefox-android'
        installPromptDismissedAt: null,
        updateAvailable: false,
        notifPermission:
            typeof Notification !== "undefined"
                ? Notification.permission
                : "denied",

        // persisted
        followed: [],
        settings: defaultSettings(),
        lastPollAt: null,
        data: {},
        clientId: null,
        installedConfirmed: false,

        // private
        _pollTimer: null,
        _audioCtx: null,
        _swReg: null,
        _heartbeatTimer: null,
        _heartbeatInFlight: false,

        init(boot) {
            const persisted = loadState();
            this.clientId = persisted.client_id || this.generateClientId();
            this.installedConfirmed = persisted.installed_confirmed === true;
            this.installPromptDismissedAt =
                persisted.installed_dismissed_at || null;
            this.followed = persisted.followed;
            this.settings = persisted.settings;
            this.lastPollAt = persisted.last_poll_at;

            this.isAuth = !!boot.isAuth;
            this.userName = boot.userName || null;
            this.buildHash = boot.buildHash || "";
            this.directFollowMmn = Number.isInteger(boot.directFollowMmn)
                ? boot.directFollowMmn
                : null;

            // merge auto-followed (owner pets) on first run / when missing
            if (Array.isArray(boot.autoFollow)) {
                for (const item of boot.autoFollow) {
                    if (!item || !item.mmn) continue;
                    if (!this.followed.find((f) => f.mmn === item.mmn)) {
                        this.followed.push({
                            mmn: item.mmn,
                            label: item.name || "MMN " + item.mmn,
                            species: item.species,
                            last_seen_at: null,
                        });
                    }
                    this.data[item.mmn] = {
                        summary: item,
                        counts: {},
                        events: [],
                    };
                }
                this.persist();
            }

            this.persist();

            this.tryDirectFollow();

            this.evaluateInstallMode();

            window.addEventListener("seg:install-available", () => {
                if (
                    this.isInstalledMode() ||
                    this.installPromptDismissedAt
                ) {
                    return;
                }
                this.installMode = "prompt";
                this.canInstall = true;
            });
            window.addEventListener("appinstalled", () => {
                this.installedConfirmed = true;
                this.installPromptDismissedAt = null;
                this.canInstall = false;
                this.installMode = null;
                this.persist();
                this.queueHeartbeat(0);
            });
            window.addEventListener("seg:update-available", (e) => {
                this._swReg = e.detail?.reg || this._swReg;
                this.updateAvailable = true;
            });
            window.addEventListener("seg:controller-changed", () => {
                window.location.reload();
            });
            document.addEventListener("visibilitychange", () => {
                if (document.visibilityState === "visible") {
                    const ageMs = this.lastPollAt
                        ? Date.now() - new Date(this.lastPollAt).getTime()
                        : Infinity;
                    if (ageMs > 5 * 60 * 1000) this.poll();
                }
            });

            this.poll();
            this.restartPolling();
            this.queueHeartbeat(0);
        },

        persist() {
            saveState({
                version: 1,
                client_id: this.clientId,
                installed_confirmed: this.installedConfirmed,
                followed: this.followed,
                settings: this.settings,
                last_poll_at: this.lastPollAt,
                installed_dismissed_at: this.installPromptDismissedAt,
            });
        },

        saveSettings() {
            this.persist();
            this.queueHeartbeat();
        },

        restartPolling() {
            if (this._pollTimer) clearInterval(this._pollTimer);
            const ms = Math.max(1, this.settings.poll_minutes) * 60 * 1000;
            this._pollTimer = setInterval(() => this.poll(), ms);
        },

        maxFollowups() {
            return this.isAuth ? 3 : 1;
        },

        hasReachedFollowupLimit() {
            return this.followed.length >= this.maxFollowups();
        },

        async addMmn() {
            this.addError = "";
            const raw = (this.addInput || "").trim();
            const match = raw.match(/(\d{1,9})/);
            if (!match) {
                this.addError = "Ingresá un número de MMN válido.";
                return;
            }
            const mmn = parseInt(match[1], 10);

            await this.addMmnByValue(mmn);
        },

        async addMmnByValue(mmn, options = {}) {
            const { silentDuplicate = false } = options;

            if (this.hasReachedFollowupLimit()) {
                this.addError = `Podés seguir hasta ${this.maxFollowups()} casos.`;
                return false;
            }

            if (this.followed.find((f) => f.mmn === mmn)) {
                if (!silentDuplicate) {
                    this.addError = "Ya estás siguiendo ese MMN.";
                }

                return false;
            }

            this.adding = true;
            try {
                const summary = await lookup(mmn);
                this.followed.push({
                    mmn: summary.mmn,
                    label: summary.name || "MMN " + summary.mmn,
                    species: summary.species,
                    last_seen_at: null,
                });
                this.data[summary.mmn] = { summary, counts: {}, events: [] };
                this.addInput = "";
                this.persist();
                this.view = "dashboard";
                this.poll(true);
                this.queueHeartbeat();
                return true;
            } catch (e) {
                this.addError =
                    e.message === "no_encontrado"
                        ? "No encontramos ese MMN."
                        : "No pudimos verificar el MMN.";
                return false;
            } finally {
                this.adding = false;
            }
        },

        tryDirectFollow() {
            if (!Number.isInteger(this.directFollowMmn)) {
                return;
            }

            this.addMmnByValue(this.directFollowMmn, { silentDuplicate: true });
        },

        removeMmn(mmn) {
            this.followed = this.followed.filter((f) => f.mmn !== mmn);
            delete this.data[mmn];
            if (this.selectedNoMatchMmn === mmn) {
                this.selectedNoMatchMmn = null;
                this.view = "dashboard";
            }
            this.persist();
            this.queueHeartbeat();
        },

        markSeen(mmn) {
            const now = new Date().toISOString();
            const entry = this.followed.find((f) => f.mmn === mmn);
            if (entry) {
                entry.last_seen_at = now;
                this.persist();
            }
            if (this.data[mmn]) {
                this.data[mmn].counts = {};
                this.data[mmn].events = [];
            }
        },

        async poll(force = false) {
            if (this.polling) return;
            if (!this.followed.length) return;

            this.polling = true;
            try {
                const since =
                    this.lastPollAt && !force
                        ? this.lastPollAt
                        : new Date(Date.now() - 24 * 3600 * 1000).toISOString();

                const ids = this.followed.map((f) => f.mmn);
                const resp = await fetchUpdates(ids, since);

                let newCount = 0;
                const newPetData = {};

                for (const mmnStr of Object.keys(resp.pets || {})) {
                    const mmn = parseInt(mmnStr, 10);
                    const petPayload = resp.pets[mmnStr];
                    const prev = this.data[mmn];
                    newPetData[mmn] = petPayload;

                    const sumCounts = (c) =>
                        Object.values(c || {}).reduce(
                            (a, b) => a + (Number(b) || 0),
                            0,
                        );
                    const total = sumCounts(petPayload.counts);
                    const prevTotal = sumCounts(prev?.counts);

                    if (total > prevTotal) {
                        newCount += total - prevTotal;
                    }
                }

                // merge: keep summary if response missing it
                for (const mmn of Object.keys(newPetData)) {
                    if (!newPetData[mmn].summary && this.data[mmn]?.summary) {
                        newPetData[mmn].summary = this.data[mmn].summary;
                    }
                }
                this.data = newPetData;
                this.lastPollAt = resp.server_time;
                this.persist();

                if (newCount > 0) {
                    if (this.settings.sound) this.playPing();
                    this.showOsNotification(
                        `Misión Mascota`,
                        `${newCount} novedad${newCount === 1 ? "" : "es"} en tus mascotas seguidas`,
                    );
                }
            } catch (e) {
                console.warn("poll failed", e);
            } finally {
                this.polling = false;
            }
        },

        async installPrompt() {
            if (typeof window.__segInstallPrompt === "function") {
                const ok = await window.__segInstallPrompt();
                if (ok) {
                    this.canInstall = false;
                    this.installMode = null;
                    this.installedConfirmed = true;
                    this.installPromptDismissedAt = null;
                    this.persist();
                    this.queueHeartbeat();
                }
            }
        },

        dismissInstallPrompt() {
            this.installPromptDismissedAt = new Date().toISOString();
            this.canInstall = false;
            this.installMode = null;
            this.persist();
        },

        evaluateInstallMode() {
            if (this.isInstalledMode()) {
                this.canInstall = false;
                this.installMode = null;
                return;
            }

            if (this.installPromptDismissedAt) {
                this.canInstall = false;
                this.installMode = null;
                return;
            }

            const ua =
                typeof navigator !== "undefined"
                    ? navigator.userAgent || ""
                    : "";
            const isIOS =
                /iPad|iPhone|iPod/i.test(ua) &&
                typeof window !== "undefined" &&
                !window.MSStream;
            const isAndroid = /Android/i.test(ua);
            const isFirefox = /Firefox|FxiOS/i.test(ua);

            if (window.__segInstallAvailable === true) {
                this.installMode = "prompt";
                this.canInstall = true;
                return;
            }

            if (isIOS) {
                this.installMode = "ios";
                this.canInstall = true;
                return;
            }

            if (isFirefox && isAndroid) {
                this.installMode = "firefox-android";
                this.canInstall = true;
                return;
            }

            this.canInstall = false;
            this.installMode = null;
        },

        async applyUpdate() {
            try {
                const reg =
                    this._swReg ||
                    (await navigator.serviceWorker.getRegistration(
                        "/seguimiento/",
                    ));
                const waiting = reg?.waiting;
                if (waiting) {
                    waiting.postMessage({ type: "SKIP_WAITING" });
                } else {
                    window.location.reload();
                }
            } catch (e) {
                window.location.reload();
            }
        },

        async checkForUpdate() {
            try {
                const data = await fetchVersion();
                if (data.hash !== this.buildHash) {
                    const reg =
                        await navigator.serviceWorker.getRegistration(
                            "/seguimiento/",
                        );
                    await reg?.update();
                }
            } catch (e) {
                // ignore
            }
        },

        async requestNotifications() {
            if (typeof Notification === "undefined") {
                this.notifPermission = "denied";
                return;
            }
            if (Notification.permission === "granted") {
                this.notifPermission = "granted";
                this.settings.notifications_enabled = true;
                this.persist();
                this.queueHeartbeat();
                return;
            }
            const result = await Notification.requestPermission();
            this.notifPermission = result;
            this.settings.notifications_enabled = result === "granted";
            this.persist();
            this.queueHeartbeat();
        },

        generateClientId() {
            if (
                typeof crypto !== "undefined" &&
                typeof crypto.randomUUID === "function"
            ) {
                return crypto.randomUUID();
            }

            return `seg-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
        },

        isInstalledMode() {
            const standaloneMode =
                typeof window.matchMedia === "function" &&
                window.matchMedia("(display-mode: standalone)").matches;
            const iosStandalone =
                typeof navigator !== "undefined" &&
                navigator.standalone === true;

            return standaloneMode || iosStandalone || this.installedConfirmed;
        },

        heartbeatPayload() {
            return {
                client_id: this.clientId,
                is_installed: this.isInstalledMode(),
                is_subscribed: this.followed.length > 0,
                followed_count: this.followed.length,
                notifications_enabled:
                    this.settings.notifications_enabled === true,
                platform:
                    navigator.userAgentData?.platform ||
                    navigator.platform ||
                    null,
                app_version: this.buildHash || null,
            };
        },

        queueHeartbeat(delayMs = 400) {
            if (this._heartbeatTimer) {
                clearTimeout(this._heartbeatTimer);
            }

            this._heartbeatTimer = setTimeout(() => {
                this.reportHeartbeat();
            }, delayMs);
        },

        async reportHeartbeat() {
            if (this._heartbeatInFlight || !this.clientId) {
                return;
            }

            this._heartbeatInFlight = true;
            try {
                await sendHeartbeat(this.heartbeatPayload());
            } catch (e) {
                console.warn("heartbeat failed", e);
            } finally {
                this._heartbeatInFlight = false;
            }
        },

        notifLabel() {
            if (this.notifPermission === "granted") return "activadas";
            if (this.notifPermission === "denied") return "bloqueadas";
            return "activar";
        },

        showOsNotification(title, body) {
            if (
                typeof Notification === "undefined" ||
                Notification.permission !== "granted"
            )
                return;
            try {
                navigator.serviceWorker
                    ?.getRegistration("/seguimiento/")
                    .then((reg) => {
                        if (reg) {
                            reg.showNotification(title, {
                                body,
                                icon: "/android-icon-192x192.png",
                                badge: "/android-icon-72x72.png",
                                tag: "seg-poll",
                                data: { url: "/seguimiento" },
                            });
                        } else {
                            new Notification(title, { body });
                        }
                    });
            } catch (e) {
                // ignore
            }
        },

        playPing() {
            try {
                if (!this._audioCtx) {
                    const Ctx =
                        window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    this._audioCtx = new Ctx();
                }
                const ctx = this._audioCtx;
                if (ctx.state === "suspended") ctx.resume();
                const now = ctx.currentTime;
                const gain = ctx.createGain();
                gain.gain.setValueAtTime(0, now);
                gain.gain.linearRampToValueAtTime(
                    this.settings.volume ?? 0.6,
                    now + 0.02,
                );
                gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.45);
                gain.connect(ctx.destination);

                [880, 1320].forEach((freq, i) => {
                    const osc = ctx.createOscillator();
                    osc.type = "sine";
                    osc.frequency.setValueAtTime(freq, now + i * 0.08);
                    osc.connect(gain);
                    osc.start(now + i * 0.08);
                    osc.stop(now + i * 0.08 + 0.4);
                });
            } catch (e) {
                // ignore (no audio support)
            }
        },

        postTypeLabel(t) {
            return (
                {
                    lost: "🔴 Perdida",
                    found: "🟢 Encontrada",
                    seen: "🟡 Avistada",
                }[t] || "—"
            );
        },
        countLabel(k) {
            return (
                {
                    comments: "💬",
                    messages: "✉️",
                    matches: "🎯",
                    sightings: "👀",
                    status_changes: "🔄",
                    expiry: "⏳",
                }[k] || k
            );
        },
        eventTypeLabel(t) {
            return (
                {
                    comment: "💬 Comentario",
                    message: "✉️ Mensaje",
                    match: "🎯 Coincidencia",
                    sighting: "👀 Avistaje",
                    expired: "⏳ Expiró",
                    expiring_soon: "⏳ Por expirar",
                    renewed: "🔄 Renovada",
                    status_change: "🔄 Estado",
                }[t] || t
            );
        },
        discardedTotal(mmn) {
            return Number(this.data[mmn]?.discarded?.total || 0);
        },
        noMatchItems() {
            if (!this.selectedNoMatchMmn) {
                return [];
            }

            return this.data[this.selectedNoMatchMmn]?.discarded?.items || [];
        },
        openNoMatchView(mmn) {
            if (this.discardedTotal(mmn) <= 0) {
                return;
            }

            this.selectedNoMatchMmn = mmn;
            this.view = "noMatches";
        },
        isActiveStatus(status) {
            return status === "A";
        },
        relativeTime(iso) {
            if (!iso) return "";
            const then = new Date(iso).getTime();
            const diff = Math.max(0, Date.now() - then) / 1000;
            if (diff < 60) return "recién";
            if (diff < 3600) return `hace ${Math.floor(diff / 60)} min`;
            if (diff < 86400) return `hace ${Math.floor(diff / 3600)} h`;
            return `hace ${Math.floor(diff / 86400)} d`;
        },
    };
};

Alpine.start();
