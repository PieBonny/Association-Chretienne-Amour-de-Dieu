// Service Worker ACAD - PWA
const CACHE_NAME = 'acad-v3';
const urlsToCache = [
  './',
  './index.php',
  './assets/css/acad-base.css',
  './assets/css/acad-unified-premium.css'
];

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(function(cache) {
        return cache.addAll(urlsToCache.map(u => new Request(u, {cache: 'reload'}))).catch(function() {});
      })
      .then(function() { return self.skipWaiting(); })
  );
});

self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(names) {
      return Promise.all(names.filter(n => n !== CACHE_NAME).map(n => caches.delete(n)));
    }).then(function() { return self.clients.claim(); })
  );
});

self.addEventListener('fetch', function(event) {
  if (event.request.method !== 'GET') return;
  const url = event.request.url;
  if (url.includes('/api/') || url.includes('dashboard.php') ||
      url.includes('login.php') || url.includes('logout.php') || url.includes('register.php') ||
      url.includes('contact.php') || url.includes('forgot_password')) return;
  event.respondWith(
    caches.match(event.request).then(function(response) {
      return response || fetch(event.request);
    })
  );
});
