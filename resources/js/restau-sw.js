/* Restau-Aljazeera — service worker (carte uniquement, jamais de données hôtel).
 * Activation immédiate sans blocage réseau pour que Chrome rende le bouton
 * « Installer l'application » actif dès la première seconde.
 */
const VERSION = 'restau-v4';
const PAGES = VERSION + '-pages';
const IMAGES = VERSION + '-images';
const SHELL = ['/restau-aljazeera', '/images/restau/icon-192.png', '/images/restau/icon-512.png'];

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k.startsWith('restau-') && !k.startsWith(VERSION)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
            .then(() => {
                caches.open(PAGES).then((cache) => cache.addAll(SHELL).catch(() => {}));
            })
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

    if (
        url.pathname === '/restau-aljazeera' ||
        url.pathname === '/restau-aljazeera/installer' ||
        url.pathname === '/restau-aljazeera/carte.json'
    ) {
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
