/**
 * DUO PLAY - Progressive Web App Service Worker
 */

const CACHE_NAME = 'duoplay-cache-v1';
const ASSETS_TO_CACHE = [
    '/',
    '/manifest.json',
    '/assets/css/custom.css',
    '/assets/js/duo-audio.js',
    '/assets/js/duo-realtime.js',
    '/assets/js/duo-reactions.js',
    '/assets/js/duo-voice.js',
    '/assets/js/duo-common.js',
    '/assets/icons/icon-192.svg',
    '/assets/icons/icon-512.svg',
    '/offline.php'
];

self.addEventListener('install', (e) => {
    e.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS_TO_CACHE);
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((k) => {
                    if (k !== CACHE_NAME) {
                        return caches.delete(k);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', (e) => {
    // Only cache GET requests
    if (e.request.method !== 'GET') return;

    // Do not cache realtime stream or API requests
    const url = new URL(e.request.url);
    if (url.pathname.includes('/api/')) return;

    e.respondWith(
        fetch(e.request).catch(() => {
            return caches.match(e.request).then((cached) => {
                if (cached) return cached;
                if (e.request.mode === 'navigate') {
                    return caches.match('/offline.php');
                }
            });
        })
    );
});

