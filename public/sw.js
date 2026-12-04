const CACHE_NAME = 'absensi-driver-v2';

// Assets to cache on install (app shell)
const STATIC_ASSETS = [
    '/',
    '/manifest.json',
    'https://fonts.bunny.net/css2?family=Inter:wght@300;400;500;600;700&display=swap',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js',
];

// Routes that should NEVER be cached (always go to network)
// Catatan: endpoint data (AJAX/JSON) juga dimasukkan di sini, bukan cuma
// endpoint tulis, karena data tsb spesifik per user/sesi dan tidak boleh
// disajikan dari cache milik user lain.
const NETWORK_ONLY_PATTERNS = [
    /\/absensi/,
    /\/pekerjaan/,
    /\/logout/,
    /\/login/,
    /\/dashboard/,
    /\/api\//,
];

// --- Install ---
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting())
            .catch((err) => console.warn('[SW] Pre-cache failed:', err))
    );
});

// --- Activate ---
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

// --- Fetch ---
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Skip non-GET and cross-origin requests (except CDN assets)
    if (request.method !== 'GET') return;
    if (url.origin !== self.location.origin &&
        !url.hostname.includes('bunny.net') &&
        !url.hostname.includes('cloudflare.com') &&
        !url.hostname.includes('jsdelivr.net') &&
        !url.hostname.includes('jquery.com') &&
        !url.hostname.includes('datatables.net')) {
        return;
    }

    // Network-only for mutation routes
    const isNetworkOnly = NETWORK_ONLY_PATTERNS.some((p) => p.test(url.pathname));
    if (isNetworkOnly) {
        event.respondWith(fetch(request));
        return;
    }

    // Vite-built assets: cache-first (hashed filenames = safe to cache forever)
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) return cached;
                return fetch(request).then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((c) => c.put(request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // HTML pages: network-first (always fresh data), fallback to cache
    if (request.headers.get('accept')?.includes('text/html')) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((c) => c.put(request, clone));
                    }
                    return response;
                })
                .catch(() => caches.match(request))
        );
        return;
    }

    // Everything else: cache only static assets (css/js/img/font).
    // Do NOT stale-while-revalidate arbitrary GET requests, since many of
    // them return user-specific JSON data and must never be served stale
    // from a different user's cache entry.
    const isStaticAsset = /\.(css|js|png|jpg|jpeg|gif|svg|webp|ico|woff2?|ttf)$/i.test(url.pathname);
    if (!isStaticAsset) {
        event.respondWith(fetch(request));
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            const fetchPromise = fetch(request).then((response) => {
                if (response.ok) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then((c) => c.put(request, clone));
                }
                return response;
            });
            return cached || fetchPromise;
        })
    );
});
