// Misión Mascota — site-wide service worker (scope /), push only.
// No fetch handler on purpose: with one, the browser would boot this worker
// before every page navigation. /avistaje has its own worker (/avistaje-sw.js)
// and /seguimiento too (/seguimiento/sw.js).

self.addEventListener('install', () => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
  let payload = {};
  try {
    payload = event.data ? event.data.json() : {};
  } catch (error) {
    payload = { title: 'Misión Mascota', body: event.data ? event.data.text() : '' };
  }

  const title = payload.title || 'Misión Mascota';
  const options = {
    body: payload.body || '',
    icon: payload.icon || '/android-icon-192x192.png',
    lang: payload.lang || 'es-AR',
    tag: payload.tag,
    renotify: Boolean(payload.tag && payload.renotify),
    data: payload.data || {},
  };

  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const target = new URL((event.notification.data && event.notification.data.url) || '/notificaciones', self.location.origin);
  if (target.origin !== self.location.origin) {
    return;
  }

  event.waitUntil((async () => {
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const client of windows) {
      if (new URL(client.url).origin !== self.location.origin) {
        continue;
      }
      try {
        // navigate() only works on pages this worker controls; /avistaje and
        // /seguimiento belong to their own workers, so fall through to a new window.
        const navigated = await client.navigate(target.href);
        if (navigated) {
          return navigated.focus();
        }
      } catch (error) {
        // not controlled by this worker
      }
    }
    return self.clients.openWindow(target.href);
  })());
});
