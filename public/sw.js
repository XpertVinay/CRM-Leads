const CACHE_VERSION = 'crm-pwa-v4';
const STATIC_CACHE = CACHE_VERSION + '-static';
const FONT_CACHE = CACHE_VERSION + '-fonts';

const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/assets/css/crm.css',
    '/assets/css/landing.css',
    '/assets/js/crm.js',
    '/assets/js/crm-validator.js',
    '/assets/js/landing.js',
    '/assets/js/pwa.js',
    '/assets/js/jquery.min.js',
    '/assets/js/jquery.validate.min.js',
    '/icons/icon.svg',
    '/icons/icon-192x192.png',
    '/icons/icon-512x512.png',
    '/icons/apple-touch-icon.png',
];

const NETWORK_ONLY_PREFIXES = [
    '/ajax/',
    '/api/',
    '/livewire/',
    '/login',
    '/register',
    '/logout',
    '/locale',
    '/go/',
    '/l/',
    '/invitations/',
    '/up',
];

const STATIC_PREFIXES = [
    '/assets/',
    '/icons/',
];

const STATIC_EXACT = [
    '/manifest.webmanifest',
    '/offline.html',
    '/favicon.ico',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE_URLS))
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== STATIC_CACHE && key !== FONT_CACHE)
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

function isNetworkOnlyPath(pathname) {
    return NETWORK_ONLY_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(prefix));
}

function isStaticAsset(pathname) {
    return STATIC_EXACT.includes(pathname) || STATIC_PREFIXES.some((prefix) => pathname.startsWith(prefix));
}

function isGoogleFontHost(hostname) {
    return hostname === 'fonts.googleapis.com' || hostname === 'fonts.gstatic.com';
}

function staleWhileRevalidate(request, cacheName) {
    return caches.open(cacheName).then((cache) =>
        cache.match(request).then((cachedResponse) => {
            const networkFetch = fetch(request)
                .then((networkResponse) => {
                    if (networkResponse && (networkResponse.ok || networkResponse.type === 'opaque')) {
                        cache.put(request, networkResponse.clone());
                    }
                    return networkResponse;
                })
                .catch(() => cachedResponse);

            return cachedResponse || networkFetch;
        })
    );
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    let url;
    try {
        url = new URL(request.url);
    } catch (_err) {
        return;
    }

    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        return;
    }

    // Never cache tenant-sensitive, CSRF, Livewire, or dynamic endpoints
    if (url.origin === self.location.origin && isNetworkOnlyPath(url.pathname)) {
        return;
    }

    // HTML navigations: Network-first, falling back to offline.html when offline.
    // Authenticated HTML responses are intentionally never stored in cache.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    // Static assets (CSS, JS, icons, manifest): Stale-while-revalidate
    if (url.origin === self.location.origin && isStaticAsset(url.pathname)) {
        event.respondWith(staleWhileRevalidate(request, STATIC_CACHE));
        return;
    }

    // Google Fonts: Stale-while-revalidate
    if (isGoogleFontHost(url.hostname)) {
        event.respondWith(staleWhileRevalidate(request, FONT_CACHE));
    }
});
