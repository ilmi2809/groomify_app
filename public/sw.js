const CACHE_NAME = 'groomify-cache-v2';

// Hanya cache aset statis, JANGAN cache halaman HTML
const STATIC_ASSETS = [
  '/manifest.json',
  '/images/icon-192.png',
  '/images/icon-512.png',
  '/images/avatar_1.png',
  '/images/avatar_2.png',
  '/images/avatar_3.png'
];

self.addEventListener('install', (e) => {
  e.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(STATIC_ASSETS);
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);

  // Jangan intercept POST, webhook, payment
  if (e.request.method !== 'GET') return;
  if (url.pathname.includes('/webhooks')) return;
  if (url.pathname.includes('/payments')) return;
  if (url.pathname.includes('/booking/payment')) return;

  // Jangan cache halaman HTML (semua request ke server Laravel)
  // HTML selalu fetch dari network agar auth state selalu up-to-date
  const isHtmlPage = e.request.headers.get('accept')?.includes('text/html');
  if (isHtmlPage) {
    e.respondWith(fetch(e.request));
    return;
  }

  // Untuk aset statis: cache-first strategy
  e.respondWith(
    caches.match(e.request).then((cachedResponse) => {
      if (cachedResponse) {
        return cachedResponse;
      }
      return fetch(e.request).then((networkResponse) => {
        // Hanya cache aset statis (build/assets, images)
        if (
          networkResponse.ok &&
          (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/'))
        ) {
          const responseClone = networkResponse.clone();
          caches.open(CACHE_NAME).then((cache) => {
            cache.put(e.request, responseClone);
          });
        }
        return networkResponse;
      });
    })
  );
});
