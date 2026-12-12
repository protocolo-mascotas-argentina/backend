// Misión Mascota — /avistaje service worker (scope /avistaje).
// Kept apart from /sw.js on purpose: a fetch handler makes the browser boot its
// worker before every navigation in scope, so only /avistaje pays for it.
// /avistaje always comes from the network so a reload shows the latest form (and a
// fresh CSRF token); the last good /avistaje is kept only as an offline fallback.
// Nothing is precached: one failing URL would stop this worker from installing
// and leave an older one serving stale pages.

const CACHE_NAME = 'mision-mascota-v4';
const OFFLINE_URL = '/avistaje';

self.addEventListener('install', () => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(
      keys
        .filter((key) => key.startsWith('mision-mascota-') && key !== CACHE_NAME)
        .map((key) => caches.delete(key))
    );
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET' || request.mode !== 'navigate') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin || url.pathname !== OFFLINE_URL) {
    return;
  }

  event.respondWith((async () => {
    try {
      const response = await fetch(request);
      if (response.ok) {
        const cache = await caches.open(CACHE_NAME);
        cache.put(OFFLINE_URL, response.clone()).catch(() => {});
      }
      return response;
    } catch (error) {
      const cached = await caches.match(OFFLINE_URL);
      return cached || Response.error();
    }
  })());
});
