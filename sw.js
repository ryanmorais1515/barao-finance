const CACHE_VERSION = 'bf-pwa-v12';
const CORE_CACHE = [
  './',
  './index.html',
  './views/register.html',
  './css/style.css',
  './css/app.css',
  './js/pwa.js',
  './js/abertura.js',
  './js/models/User.js',
  './js/controllers/AuthController.js',
  './manifest.webmanifest',
  './assets/icons/icon.svg',
  './assets/icons/icon-maskable.svg',
  './assets/fonts/inter-latin.woff2',
  './assets/fonts/manrope-latin.woff2'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_VERSION).then((cache) => cache.addAll(CORE_CACHE))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key !== CACHE_VERSION)
          .map((key) => caches.delete(key))
      )
    )
  );
  self.clients.claim();
});

self.addEventListener('message', (event) => {
  if (!event.data || typeof event.data !== 'object') return;

  if (event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const requestUrl = new URL(event.request.url);
  if (requestUrl.origin !== self.location.origin) return;

  // Nunca cacheia a API para evitar dados inconsistentes entre telas.
  if (requestUrl.pathname.includes('/backend/api/')) {
    event.respondWith(fetch(event.request));
    return;
  }

  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request, { cache: 'no-store' })
        .then((response) => {
          const clone = response.clone();
          caches.open(CACHE_VERSION).then((cache) => cache.put(event.request, clone));
          return response;
        })
        .catch(async () => {
          const cached = await caches.match(event.request);
          if (cached) return cached;
          return caches.match('./index.html');
        })
    );
    return;
  }

  const isCriticalAsset = /\.(?:css|js|mjs|html|webmanifest)$/i.test(requestUrl.pathname);

  // Arquivo versionado (app.css?v=<data do arquivo>): o conteúdo daquela versão nunca muda, então vem do
  // cache do aparelho sem esperar a rede. Cada publicação muda o ?v= e o aparelho busca a versão nova.
  if (isCriticalAsset && requestUrl.searchParams.has('v')) {
    event.respondWith(
      caches.match(event.request).then((cached) => cached || fetch(event.request).then((response) => {
        if (response.ok) { const clone = response.clone(); caches.open(CACHE_VERSION).then((cache) => cache.put(event.request, clone)); }
        return response;
      }))
    );
    return;
  }

  if (isCriticalAsset) {
    event.respondWith(
      fetch(event.request, { cache: 'no-store' })
        .then((response) => {
          const clone = response.clone();
          caches.open(CACHE_VERSION).then((cache) => cache.put(event.request, clone));
          return response;
        })
        .catch(async () => {
          const cached = await caches.match(event.request);
          if (cached) return cached;
          return fetch(event.request);
        })
    );
    return;
  }

  event.respondWith(
    caches.match(event.request).then((cached) => {
      if (cached) return cached;
      return fetch(event.request).then((response) => {
        const clone = response.clone();
        caches.open(CACHE_VERSION).then((cache) => cache.put(event.request, clone));
        return response;
      });
    })
  );
});
