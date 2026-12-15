/* Al Jazeera Hotel — PWA service worker (local / installable)
 * Network-only: no offline cache of hotel data (reservations, JSON, APIs).
 * Purpose: allow Chrome "Install app" without Play Store.
 */
const SW_VERSION = 'aj-pwa-v2';

self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(Promise.resolve());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k.startsWith('aj-') && k !== SW_VERSION).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    event.respondWith(fetch(req));
});
