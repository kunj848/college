/* Nakum Admin Pro — Safe Static-Only Service Worker */
'use strict';

const CACHE_NAME = 'nakum-admin-pro-v1';
const STATIC_ASSETS = [
  './offline.html',
  './manifest.webmanifest',
  './assets/icons/icon-192.png',
  './assets/icons/icon-512.png',
  './assets/icons/apple-touch-icon.png',
  './assets/css/admin.css',
  './assets/js/admin.js'
];

self.addEventListener('install', function (event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function (cache) {
      return Promise.all(
        STATIC_ASSETS.map(function (url) {
          return cache.add(new Request(url, { cache: 'reload' })).catch(function () {
            return null;
          });
        })
      );
    })
  );
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(
        keys
          .filter(function (k) { return k !== CACHE_NAME && k.indexOf('nakum-admin-pro-') === 0; })
          .map(function (k) { return caches.delete(k); })
      );
    }).then(function () {
      return self.clients.claim();
    })
  );
});

self.addEventListener('message', function (event) {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

function isCacheableStaticAsset(url) {
  if (url.origin !== self.location.origin) return false;
  var p = url.pathname;
  // Never cache PHP endpoints, APIs, actions, uploads, or private storage.
  if (/\.php($|\?)/i.test(p)) return false;
  if (/\/(api|actions|storage|uploads)\//i.test(p)) return false;
  return /\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?|webmanifest|html)$/i.test(p);
}

self.addEventListener('fetch', function (event) {
  var req = event.request;
  if (req.method !== 'GET') return;

  var url;
  try {
    url = new URL(req.url);
  } catch (e) {
    return;
  }

  // Never intercept authenticated APIs, form actions, or cross-origin requests.
  if (url.origin !== self.location.origin) return;
  if (/\/(api|actions|storage|uploads)\//i.test(url.pathname)) return;

  // Navigation requests: network-first, offline fallback page ONLY (never cache private PHP HTML).
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(function () {
        return caches.match('./offline.html');
      })
    );
    return;
  }

  // Static admin assets only: stale-while-revalidate.
  if (isCacheableStaticAsset(url)) {
    event.respondWith(
      caches.open(CACHE_NAME).then(function (cache) {
        return cache.match(req).then(function (cached) {
          var networkFetch = fetch(req).then(function (res) {
            if (res && res.ok && res.type === 'basic') {
              cache.put(req, res.clone());
            }
            return res;
          }).catch(function () {
            return cached;
          });
          return cached || networkFetch;
        });
      })
    );
  }
});
