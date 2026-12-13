/* Service worker PWA: aset statis di-cache, halaman selalu dari jaringan (data selalu terbaru),
   dan halaman offline saat koneksi putus. */
const CACHE = 'sim-perumahan-v1';
const OFFLINE = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((c) => c.addAll([OFFLINE, '/icons/icon.svg', '/icons/icon-192.png'])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET' || new URL(req.url).origin !== self.location.origin) return;

    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
        return;
    }

    if (req.url.includes('/build/') || req.url.includes('/icons/')) {
        event.respondWith(
            caches.match(req).then(
                (hit) =>
                    hit ||
                    fetch(req).then((res) => {
                        const copy = res.clone();
                        caches.open(CACHE).then((c) => c.put(req, copy));
                        return res;
                    }),
            ),
        );
    }
});
