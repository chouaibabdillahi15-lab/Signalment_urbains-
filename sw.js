/* Service worker Signalement de problèmes urbains : met en cache uniquement les fichiers statiques.
   Les pages PHP (données privées) ne sont JAMAIS mises en cache. */
var CACHE = 'signalement-djibouti-v1';
var STATIC = ['assets/css/style.css', 'assets/js/app.js', 'assets/icons/icon-192.png', 'offline.html'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(CACHE).then(function (c) { return c.addAll(STATIC); }));
  self.skipWaiting();
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
  }));
  self.clients.claim();
});

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // Pages : réseau d'abord, page hors-ligne en secours
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(function () { return caches.match('offline.html'); }));
    return;
  }
  // Fichiers statiques : réseau d'abord (toujours à jour), cache en secours
  if (/\/assets\/(css|js|icons)\//.test(url.pathname)) {
    e.respondWith(fetch(req).then(function (res) {
      var copy = res.clone();
      caches.open(CACHE).then(function (c) { c.put(req, copy); });
      return res;
    }).catch(function () { return caches.match(req); }));
  }
});
