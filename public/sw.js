// Service Worker — Iron Store ERP (offline UI assets)
const CACHE_NAME = 'ironstore-static-v2';
const RUNTIME_CACHE = 'ironstore-runtime-v2';

const STATIC_ASSETS = [
    '/offline.html',
    '/manifest.json',
    '/css/inter.css',
    '/css/urdu.css',
    '/css/erp.css',
    '/js/erp.js',
    '/vendor/bootstrap/css/bootstrap.min.css',
    '/vendor/bootstrap/js/bootstrap.bundle.min.js',
    '/vendor/bootstrap-icons/bootstrap-icons.min.css',
    '/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2',
    '/vendor/lucide/lucide.min.js',
    '/fonts/inter/inter-400.woff2',
    '/fonts/inter/inter-500.woff2',
    '/fonts/inter/inter-600.woff2',
    '/fonts/inter/inter-700.woff2',
    '/fonts/noto-nastaliq-urdu/noto-nastaliq-urdu-400.woff2',
    '/fonts/noto-nastaliq-urdu/noto-nastaliq-urdu-600.woff2',
    '/images/logo/logo.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS.map((url) => new Request(url, { cache: 'reload' }))))
            .then(() => self.skipWaiting())
            .catch(() => {})
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => Promise.all(
            cacheNames
                .filter((name) => name !== CACHE_NAME && name !== RUNTIME_CACHE)
                .map((name) => caches.delete(name))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== location.origin) {
        return;
    }

    if (isStaticAsset(url.pathname)) {
        event.respondWith(cacheFirst(request));
        return;
    }

    if (request.headers.get('accept')?.includes('text/html')) {
        event.respondWith(networkFirstWithOfflineFallback(request));
        return;
    }

    event.respondWith(networkFirst(request));
});

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }

    try {
        const response = await fetch(request);
        if (response.ok) {
            const cache = await caches.open(RUNTIME_CACHE);
            cache.put(request, response.clone());
        }
        return response;
    } catch {
        if (request.headers.get('accept')?.includes('text/html')) {
            return caches.match('/offline.html');
        }
        throw new Error('Offline');
    }
}

async function networkFirst(request) {
    try {
        const response = await fetch(request);
        if (response.ok) {
            const cache = await caches.open(RUNTIME_CACHE);
            cache.put(request, response.clone());
        }
        return response;
    } catch {
        const cached = await caches.match(request);
        if (cached) {
            return cached;
        }
        throw new Error('Offline');
    }
}

async function networkFirstWithOfflineFallback(request) {
    try {
        const response = await fetch(request);
        if (response.ok) {
            const cache = await caches.open(RUNTIME_CACHE);
            cache.put(request, response.clone());
        }
        return response;
    } catch {
        const cached = await caches.match(request);
        if (cached) {
            return cached;
        }
        return (await caches.match('/offline.html')) ?? new Response('Offline', { status: 503 });
    }
}

function isStaticAsset(pathname) {
    return (
        pathname.startsWith('/css/')
        || pathname.startsWith('/js/')
        || pathname.startsWith('/vendor/')
        || pathname.startsWith('/fonts/')
        || pathname.startsWith('/images/')
        || pathname.startsWith('/build/')
        || /\.(css|js|woff2?|ttf|eot|png|jpe?g|gif|svg|webp|ico)$/i.test(pathname)
    );
}
