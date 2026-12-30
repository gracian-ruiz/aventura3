// Aplicación instalada en el móvil: solo guarda el aviso de "No hay conexión".
// Las páginas llevan datos de clientes y se piden siempre al servidor; no se guardan en el móvil.
const CAJA = 'aventura-1';
const AVISO = 'sin-conexion.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CAJA).then((caja) => caja.add(new Request(AVISO, { cache: 'reload' }))));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys()
        .then((cajas) => Promise.all(cajas.filter((caja) => caja.startsWith('aventura-') && caja !== CAJA).map((caja) => caches.delete(caja))))
        .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;
    event.respondWith(fetch(event.request).catch(async () => (await caches.match(AVISO)) || Response.error()));
});
