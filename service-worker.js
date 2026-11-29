'use strict';

const CACHE_PREFIX = 'carebridge-shell-';
const CACHE_NAME = `${CACHE_PREFIX}v22`;
const STATIC_ASSETS = [
    'frontend/assets/css/admin.css',
    'assets/css/landing.css',
    'frontend/assets/css/auth.css',
    'frontend/assets/css/billing.css',
    'frontend/assets/css/components.css',
    'frontend/assets/css/doctor.css',
    'frontend/assets/css/emergency.css',
    'frontend/assets/css/fees.css',
    'frontend/assets/css/layout.css',
    'frontend/assets/css/medical-aid.css',
    'frontend/assets/css/monitoring.css',
    'frontend/assets/css/nursing.css',
    'frontend/assets/css/pharmacy.css',
    'frontend/assets/css/reception.css',
    'frontend/assets/css/specialist.css',
    'frontend/assets/css/staff-layout.css',
    'frontend/assets/css/testing.css',
    'frontend/assets/css/therapy.css',
    'frontend/assets/css/tokens.css',
    'frontend/assets/css/print.css',
    'frontend/assets/css/ui-enhancements.css',
    'frontend/assets/css/offline.css',
    'frontend/assets/js/admin.js',
    'frontend/assets/js/api.js',
    'frontend/assets/js/auth.js',
    'frontend/assets/js/billing.js',
    'frontend/assets/js/doctor.js',
    'frontend/assets/js/emergency.js',
    'frontend/assets/js/fees-import.js',
    'frontend/assets/js/layout.js',
    'frontend/assets/js/medical-aid.js',
    'frontend/assets/js/nursing.js',
    'frontend/assets/js/offline-queue.js',
    'frontend/assets/js/offline-page.js',
    'frontend/assets/js/pharmacy.js',
    'frontend/assets/js/reception.js',
    'frontend/assets/js/reception-workspace.js',
    'frontend/assets/js/specialist.js',
    'frontend/assets/js/staff-sidebar.js',
    'frontend/assets/js/testing.js',
    'frontend/assets/js/therapy.js',
    'frontend/assets/js/ui-enhancements.js',
    'frontend/assets/js/visit-status.js',
    'frontend/offline.html',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => Promise.all(
            STATIC_ASSETS.map((asset) => cache.add(new Request(
                new URL(asset, self.registration.scope),
                { cache: 'reload' }
            )))
        )).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => Promise.all(
            cacheNames
                .filter((name) => name.startsWith(CACHE_PREFIX) && name !== CACHE_NAME)
                .map((name) => caches.delete(name))
        )).then(() => self.clients.claim())
    );
});

async function serveStaticAsset(request) {
    const cache = await caches.open(CACHE_NAME);
    const cached = await cache.match(request);
    const updated = fetch(request).then(async (response) => {
        if (response.ok) {
            await cache.put(request, response.clone());
        }
        return response;
    }).catch(() => null);

    return cached || await updated || new Response('', { status: 503 });
}

async function serveOfflineFallback() {
    const fallbackUrl = new URL('frontend/offline.html', self.registration.scope);
    return await caches.match(fallbackUrl) || new Response(
        'The hospital server is unreachable. Reconnect and retry.',
        { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } }
    );
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const requestUrl = new URL(request.url);
    const scopePath = new URL(self.registration.scope).pathname;
    if (requestUrl.origin !== self.location.origin
        || !requestUrl.pathname.startsWith(scopePath)) {
        return;
    }

    const assetsPath = new URL('frontend/assets/', self.registration.scope).pathname;
    if (requestUrl.pathname.startsWith(assetsPath)) {
        event.respondWith(serveStaticAsset(request));
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).then((response) => response.status >= 500
                ? serveOfflineFallback()
                : response
            ).catch(() => serveOfflineFallback())
        );
    }
});
