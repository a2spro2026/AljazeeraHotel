/* Restau-Aljazeera — service worker (carte uniquement, jamais de données hôtel).
 * - carte.json et page : réseau d'abord, copie locale si hors ligne
 * - photos de la carte : copie locale d'abord, mise à jour en arrière-plan
 */
const VERSION = 'restau-v3';
const PAGES = VERSION + '-pages';
const IMAGES = VERSION + '-images';
const SHELL = ['/restau-aljazeera', '/images/restau/icon-192.png', '/images/restau/icon-512.png'];

self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(caches.open(PAGES).then((cache) => cache.addAll(SHELL).catch(() => {})));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k.startsWith('restau-') && !k.startsWith(VERSION)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

function networkFirst(request) {
    return fetch(request)
        .then((response) => {
            if (response && response.ok) {
                const copy = response.clone();
                caches.open(PAGES).then((cache) => cache.put(request, copy));
            }
            return response;
        })
        .catch(() => caches.match(request).then((hit) => hit || caches.match('/restau-aljazeera')));
}

function staleWhileRevalidate(request) {
    return caches.open(IMAGES).then((cache) =>
        cache.match(request).then((hit) => {
            const refresh = fetch(request)
                .then((response) => {
                    if (response && response.ok) cache.put(request, response.clone());
                    return response;
                })
                .catch(() => hit);
            return hit || refresh;
        })
    );
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (url.pathname === '/restau-aljazeera' || url.pathname === '/restau-aljazeera/carte.json') {
        event.respondWith(networkFirst(request));
        return;
    }
    if (
        url.pathname.startsWith('/images/carte/') ||
        url.pathname.startsWith('/images/restau/') ||
        url.pathname.startsWith('/restaurant/photo/')
    ) {
        event.respondWith(staleWhileRevalidate(request));
    }
});
