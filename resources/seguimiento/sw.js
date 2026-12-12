// Misión Mascota — /seguimiento PWA service worker
// Scope: /seguimiento/. Independent from /sw.js (which serves /avistaje).

const SW_VERSION = 'seg-v3';
const SHELL_CACHE = `seg-shell-${SW_VERSION}`;
const RUNTIME_CACHE = `seg-runtime-${SW_VERSION}`;
// Written by the page (store.js) on every save; outside the "seg-" prefix so
// version bumps never wipe it.
const STATE_CACHE = 'seguimiento-state';

const SHELL_URLS = [
  '/seguimiento',
  '/seguimiento/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(SHELL_CACHE).then((cache) => cache.addAll(SHELL_URLS)).catch(() => {})
  );
  // Wait for explicit message before activating new SW (controlled by app banner).
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(
      keys
        .filter((k) => k.startsWith('seg-') && !k.endsWith(SW_VERSION))
        .map((k) => caches.delete(k))
    );
    await self.clients.claim();
  })());
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') {
    return;
  }
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  // API: network-first with 5s timeout, fallback to cache for lookup/version.
  if (url.pathname.startsWith('/api/seguimiento/')) {
    const cacheable = url.pathname.includes('/lookup/') || url.pathname.includes('/version');
    event.respondWith(networkFirst(req, RUNTIME_CACHE, cacheable, 5000));
    return;
  }

  // Vite-built assets and shell: cache-first.
  if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/seguimiento')) {
    event.respondWith(cacheFirst(req, RUNTIME_CACHE));
    return;
  }

  // Icons / audio assets at root: cache-first.
  if (url.pathname.match(/\.(png|jpg|jpeg|svg|webp|mp3|ogg|woff2?)$/)) {
    event.respondWith(cacheFirst(req, RUNTIME_CACHE));
  }
});

self.addEventListener('periodicsync', (event) => {
  if (event.tag === 'seg-poll') {
    event.waitUntil(pollForUpdates());
  }
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const url = event.notification.data?.url || '/seguimiento';
  event.waitUntil((async () => {
    const all = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const client of all) {
      if (client.url.includes('/seguimiento')) {
        client.focus();
        client.postMessage({ type: 'NAVIGATE', url });
        return;
      }
    }
    await self.clients.openWindow(url);
  })());
});

async function networkFirst(req, cacheName, cacheable, timeoutMs) {
  const cache = await caches.open(cacheName);
  try {
    const fresh = await Promise.race([
      fetch(req, { credentials: 'include' }),
      new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), timeoutMs)),
    ]);
    if (cacheable && fresh && fresh.ok) {
      cache.put(req, fresh.clone()).catch(() => {});
    }
    return fresh;
  } catch (e) {
    const cached = await cache.match(req);
    if (cached) return cached;
    return new Response(JSON.stringify({ error: 'offline' }), {
      status: 503,
      headers: { 'Content-Type': 'application/json' },
    });
  }
}

async function cacheFirst(req, cacheName) {
  const cache = await caches.open(cacheName);
  const cached = await cache.match(req);
  if (cached) return cached;
  try {
    const fresh = await fetch(req);
    if (fresh && fresh.ok) {
      cache.put(req, fresh.clone()).catch(() => {});
    }
    return fresh;
  } catch (e) {
    return cached || Response.error();
  }
}

async function pollForUpdates() {
  try {
    const stateResp = await caches.match('/seguimiento/state.json');
    if (!stateResp) return;
    const state = await stateResp.json();
    const followed = state.followed || [];
    if (!followed.length || state.notifications_enabled === false) return;

    const ids = followed.map((p) => p.mmn).join(',');
    const since = state.last_poll_at || new Date(Date.now() - 6 * 3600 * 1000).toISOString();

    const resp = await fetch(`/api/seguimiento/updates?pets=${ids}&since=${encodeURIComponent(since)}`, {
      credentials: 'include',
    });
    if (!resp.ok) return;
    const data = await resp.json();

    let newCount = 0;
    for (const mmn of Object.keys(data.pets || {})) {
      const pet = data.pets[mmn];
      const counts = pet.counts || {};
      const total = (counts.comments || 0) + (counts.messages || 0) + (counts.matches || 0) + (counts.sightings || 0) + (counts.expiry || 0) + (counts.status_changes || 0);
      if (total > 0) {
        newCount += total;
        const summary = pet.summary || {};
        await self.registration.showNotification(`MM ${summary.name || ('MMN ' + mmn)}`, {
          body: `${total} novedad${total === 1 ? '' : 'es'} en tu seguimiento`,
          tag: `seg-${mmn}`,
          icon: '/android-icon-192x192.png',
          badge: '/android-icon-72x72.png',
          data: { url: `/seguimiento#mmn-${mmn}` },
        });
      }
    }

    const newState = { ...state, last_poll_at: data.server_time };
    const cache = await caches.open(STATE_CACHE);
    await cache.put('/seguimiento/state.json', new Response(JSON.stringify(newState), {
      headers: { 'Content-Type': 'application/json' },
    }));
  } catch (e) {
    // swallow — best effort
  }
}
