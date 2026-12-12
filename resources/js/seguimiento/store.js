const STORAGE_KEY = "mm_seguimiento_v1";

const DEFAULTS = {
    version: 1,
    client_id: null,
    installed_confirmed: false,
    followed: [],
    settings: {
        sound: true,
        volume: 0.6,
        poll_minutes: 15,
        notifications_enabled: false,
    },
    last_poll_at: null,
    installed_dismissed_at: null,
};

export function loadState() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return structuredClone(DEFAULTS);
        }
        const parsed = JSON.parse(raw);
        if (parsed.version !== DEFAULTS.version) {
            return structuredClone(DEFAULTS);
        }
        return {
            ...structuredClone(DEFAULTS),
            ...parsed,
            settings: { ...DEFAULTS.settings, ...(parsed.settings || {}) },
            followed: Array.isArray(parsed.followed) ? parsed.followed : [],
        };
    } catch (e) {
        return structuredClone(DEFAULTS);
    }
}

export function saveState(state) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch (e) {
        // quota or disabled — ignore
    }
    mirrorStateForServiceWorker(state);
}

/**
 * The service worker cannot read localStorage, so its background poll reads
 * this copy from the Cache API. The cache name must not start with "seg-":
 * the worker deletes those on every version bump.
 */
export const SW_STATE_CACHE = "seguimiento-state";
export const SW_STATE_URL = "/seguimiento/state.json";

function mirrorStateForServiceWorker(state) {
    if (typeof caches === "undefined") {
        return;
    }
    caches
        .open(SW_STATE_CACHE)
        .then((cache) =>
            cache.put(
                SW_STATE_URL,
                new Response(
                    JSON.stringify({
                        followed: state.followed,
                        last_poll_at: state.last_poll_at,
                        notifications_enabled:
                            state.settings?.notifications_enabled === true,
                    }),
                    { headers: { "Content-Type": "application/json" } },
                ),
            ),
        )
        .catch(() => {});
}

export function defaultSettings() {
    return structuredClone(DEFAULTS.settings);
}
