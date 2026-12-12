/**
 * Web Push for logged-in accounts. Only active when the layout rendered the
 * `mm-push` meta (PushGate said this account may subscribe). Registers the
 * push-only /sw.js, keeps an existing subscription's keys current, drops
 * this device's subscription on logout, and backs the `pushOptIn` card.
 */
const SNOOZE_KEY = "mm_push_snoozed_until";
const SNOOZE_DAYS = 30;

const meta = document.querySelector('meta[name="mm-push"]');
const config = meta
    ? {
          key: meta.dataset.key,
          subscribeUrl: meta.dataset.subscribe,
          unsubscribeUrl: meta.dataset.unsubscribe,
      }
    : null;

let registrationPromise = null;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || "";
}

function isIos() {
    return /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);
}

function isStandalone() {
    return window.matchMedia?.("(display-mode: standalone)").matches || window.navigator.standalone === true;
}

export function pushSupport() {
    if (!config || !config.key) {
        return "unsupported";
    }
    if ("serviceWorker" in navigator && "PushManager" in window && "Notification" in window) {
        return "ok";
    }
    if (isIos() && !isStandalone()) {
        return "ios-install";
    }
    return "unsupported";
}

function registration() {
    if (!registrationPromise) {
        registrationPromise = navigator.serviceWorker
            .register("/sw.js", { scope: "/", updateViaCache: "none" })
            .then(() => navigator.serviceWorker.ready);
    }
    return registrationPromise;
}

function keyToBytes(base64) {
    const padding = "=".repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, "+").replace(/_/g, "/"));
    return Uint8Array.from(raw, (char) => char.charCodeAt(0));
}

async function currentSubscription() {
    if (pushSupport() !== "ok") {
        return null;
    }
    const reg = await registration();
    return reg.pushManager.getSubscription();
}

async function save(subscription, refresh) {
    const json = subscription.toJSON();
    const encoding = (window.PushManager.supportedContentEncodings || ["aes128gcm"]).includes("aes128gcm") ? "aes128gcm" : "aesgcm";
    const response = await fetch(config.subscribeUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken(),
        },
        body: JSON.stringify({
            endpoint: json.endpoint,
            keys: json.keys,
            content_encoding: encoding,
            refresh: refresh,
        }),
    });
    if (!response.ok) {
        throw new Error("push subscribe failed: " + response.status);
    }
    return (await response.json()).subscribed === true;
}

async function forget(endpoint) {
    await fetch(config.unsubscribeUrl, {
        method: "DELETE",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken(),
        },
        body: JSON.stringify({ endpoint }),
    }).catch(() => {});
}

/**
 * @returns {Promise<"subscribed"|"default"|"denied"|"ios-install"|"unsupported">}
 */
export async function pushState() {
    const support = pushSupport();
    if (support !== "ok") {
        return support;
    }
    if (Notification.permission === "denied") {
        return "denied";
    }
    const subscription = await currentSubscription();
    return subscription && Notification.permission === "granted" ? "subscribed" : "default";
}

export async function enablePush() {
    const permission = await Notification.requestPermission();
    if (permission !== "granted") {
        return permission === "denied" ? "denied" : "default";
    }
    const reg = await registration();
    const subscription =
        (await reg.pushManager.getSubscription()) ||
        (await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyToBytes(config.key) }));
    await save(subscription, false);
    return "subscribed";
}

export async function disablePush() {
    const subscription = await currentSubscription();
    if (subscription) {
        const endpoint = subscription.endpoint;
        await subscription.unsubscribe().catch(() => {});
        await forget(endpoint);
    }
    return pushSupport() === "ok" && Notification.permission === "denied" ? "denied" : "default";
}

function isSnoozed() {
    const until = Number(localStorage.getItem(SNOOZE_KEY) || 0);
    return until > Date.now();
}

function snooze() {
    try {
        localStorage.setItem(SNOOZE_KEY, String(Date.now() + SNOOZE_DAYS * 24 * 60 * 60 * 1000));
    } catch (error) {
        // storage disabled — the card simply shows again next time
    }
}

if (config && pushSupport() === "ok") {
    window.addEventListener("load", async () => {
        try {
            const subscription = await currentSubscription();
            if (subscription && Notification.permission === "granted") {
                await save(subscription, true);
            }
        } catch (error) {
            // best effort: the next page load tries again
        }
    });

    document.addEventListener(
        "submit",
        (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.dataset.pushLogoutHandled) {
                return;
            }
            const action = new URL(form.action, window.location.href);
            if (action.origin !== window.location.origin || action.pathname !== "/logout") {
                return;
            }
            event.preventDefault();
            form.dataset.pushLogoutHandled = "1";
            const timeout = new Promise((resolve) => setTimeout(resolve, 1500));
            Promise.race([disablePush(), timeout]).finally(() => form.submit());
        },
        true,
    );
}

document.addEventListener("alpine:init", () => {
    window.Alpine.data("pushOptIn", (persistent = false) => ({
        state: "loading",
        offered: false,
        working: false,
        failed: false,
        persistent,

        async init() {
            this.state = await pushState().catch(() => "unsupported");
            // Decided once, so the card stays to confirm whatever the person picks.
            this.offered = this.persistent || ((this.state === "default" || this.state === "ios-install") && !isSnoozed());
        },

        get visible() {
            return this.offered && this.state !== "loading";
        },

        async enable() {
            this.working = true;
            this.failed = false;
            try {
                this.state = await enablePush();
            } catch (error) {
                this.failed = true;
            } finally {
                this.working = false;
            }
        },

        async disable() {
            this.working = true;
            this.failed = false;
            try {
                this.state = await disablePush();
            } catch (error) {
                this.failed = true;
            } finally {
                this.working = false;
            }
        },

        later() {
            snooze();
            this.state = "snoozed";
        },
    }));
});
