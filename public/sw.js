// Minimal service worker: network first for pages, offline fallback page.
// Paths are relative to this file, so the app also works from a subfolder.
const CACHE = 'amigo-secreto-v2';
const OFFLINE_URL = new URL('offline.html', self.location).href;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll([OFFLINE_URL, new URL('icons/icon-192.png', self.location).href])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key)))),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') {
        return;
    }

    event.respondWith(fetch(event.request).catch(() => caches.match(OFFLINE_URL)));
});
