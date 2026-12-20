const CACHE_SHELL = 'acces-shell-v3'; // bumped — fix de clone() + push notifications
const CACHE_TILES = 'acces-tiles-v1';
const CACHE_CDN   = 'acces-cdn-v1';

// ── Helper: fetch con timeout (evita ERR_TIMED_OUT del browser) ──
function fetchWithTimeout(req, ms) {
    const ctrl  = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), ms);
    return fetch(req, { signal: ctrl.signal }).finally(() => clearTimeout(timer));
}

// ── Página offline inline (fallback cuando no hay caché ni red) ──
function offlineFallback() {
    return new Response(`<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sin conexión — Logística</title>
<style>
body{font-family:system-ui,sans-serif;background:#1a1a1a;color:#fff;
     display:flex;align-items:center;justify-content:center;
     min-height:100vh;margin:0;text-align:center;padding:2rem}
h2{color:#f05010;margin-bottom:.5rem}
p{color:rgba(255,255,255,.6);margin-bottom:2rem}
button{background:#f05010;color:#fff;border:none;padding:.75rem 2rem;
       border-radius:8px;font-size:1rem;cursor:pointer}
</style>
</head>
<body>
<div>
  <div style="font-size:4rem">📡</div>
  <h2>Sin conexión</h2>
  <p>Revisá tu internet e intentá de nuevo.</p>
  <button onclick="location.reload()">Reintentar</button>
</div>
</body>
</html>`, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

// ── Install ───────────────────────────────────────────────
self.addEventListener('install', event => {
    self.skipWaiting();
});

// ── Activate: limpia cachés viejas ────────────────────────
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys.filter(k => ![CACHE_SHELL, CACHE_TILES, CACHE_CDN].includes(k))
                    .map(k => caches.delete(k))
            )
        ).then(() => self.clients.claim())
    );
});

// ── Fetch ─────────────────────────────────────────────────
self.addEventListener('fetch', event => {
    const req = event.request;
    const url = new URL(req.url);

    // No interceptar POSTs
    if (req.method !== 'GET') return;
    // No interceptar OSRM ni Google
    if (url.hostname.includes('project-osrm.org')) return;
    if (url.hostname.includes('google.com')) return;
    // No interceptar el endpoint de ping de conectividad
    if (url.searchParams.has('_acces_ping')) return;

    // ── Tiles OSM — cache permanente (cache-first) ────────
    if (url.hostname.includes('tile.openstreetmap.org')) {
        event.respondWith(
            caches.open(CACHE_TILES).then(cache =>
                cache.match(req).then(cached => {
                    if (cached) return cached;
                    return fetch(req).then(res => {
                        if (res && res.ok) cache.put(req, res.clone());
                        return res;
                    }).catch(() => new Response('', { status: 503 }));
                })
            )
        );
        return;
    }

    // ── CDN (Bootstrap, Leaflet, jQuery…) — cache permanente ──
    const cdnHosts = ['cdn.jsdelivr.net','unpkg.com','datatables.net',
                      'cdnjs.cloudflare.com','code.jquery.com'];
    if (cdnHosts.some(h => url.hostname.includes(h))) {
        event.respondWith(
            caches.open(CACHE_CDN).then(cache =>
                cache.match(req).then(cached => {
                    if (cached) return cached;
                    return fetch(req).then(res => {
                        if (res && res.ok) cache.put(req, res.clone());
                        return res;
                    }).catch(() => new Response('', { status: 503 }));
                })
            )
        );
        return;
    }

    // ── Páginas de la app — network-first con timeout 5 s ──
    // Si la red no responde en 5 s → servir desde caché → página offline
    if (req.mode === 'navigate') {
        event.respondWith(
            fetchWithTimeout(req, 5000)
                .then(res => {
                    if (res && res.ok) {
                        // Clonar SINCRÓNICAMENTE, antes de devolver res — si se clona
                        // dentro del .then() de caches.open() (async), el body de res
                        // ya puede estar consumido por el navegador y clone() explota
                        // con "Response body is already used".
                        const resClone = res.clone();
                        caches.open(CACHE_SHELL).then(c => c.put(req, resClone));
                    }
                    return res;
                })
                .catch(() =>
                    caches.match(req).then(cached => cached || offlineFallback())
                )
        );
        return;
    }

    // ── Resto (JS, CSS, imágenes locales) — cache-first ──
    event.respondWith(
        caches.match(req).then(cached => {
            if (cached) return cached;
            return fetchWithTimeout(req, 8000).then(res => {
                if (res && res.ok) {
                    const resClone = res.clone();
                    caches.open(CACHE_SHELL).then(c => c.put(req, resClone));
                }
                return res;
            }).catch(() => new Response('', { status: 503 }));
        })
    );
});

// ── Push: muestra la notificación del sistema aunque la app esté cerrada ──
self.addEventListener('push', event => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { /* payload vacío o no-JSON */ }

    const title = data.title || 'Acces';
    const options = {
        body: data.body || 'Tenés novedades en Acces.',
        icon: 'acces-icono-cuadrado.png',
        badge: 'acces-icono-cuadrado.png',
        data: { url: data.url || '/' },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

// ── Click en la notificación: enfoca una pestaña abierta o abre una nueva ──
self.addEventListener('notificationclick', event => {
    event.notification.close();
    const url = event.notification.data && event.notification.data.url ? event.notification.data.url : '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
            for (const c of list) {
                if (c.url.includes(url) && 'focus' in c) return c.focus();
            }
            if (clients.openWindow) return clients.openWindow(url);
        })
    );
});
