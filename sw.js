var CACHE = 'helpsite-shell-v1';
var SHELL = [
    './index.html',
    './form.html',
    './scan.html',
    './manifest.json',
    './stp.ico',
    './js/pwa.js',
    './js/qr-scan.js',
    './js/qr-target.js',
    './js/jsQR.js',
    './icons/apple-touch-icon.png',
    './icons/icon-192.png',
    './icons/icon-512.png'
];

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(CACHE).then(function (cache) {
        return cache.addAll(SHELL);
    }).then(function () {
        return self.skipWaiting();
    }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (key) {
            return key !== CACHE;
        }).map(function (key) {
            return caches.delete(key);
        }));
    }).then(function () {
        return self.clients.claim();
    }));
});

self.addEventListener('fetch', function (event) {
    if (event.request.method !== 'GET') return;
    var url = new URL(event.request.url);
    if (url.origin !== self.location.origin) return;
    if (url.pathname.indexOf('/admin/') !== -1 || /\/(send|flush|asset|icon|logo)\.php$/.test(url.pathname)) return;

    event.respondWith(fetch(event.request).then(function (response) {
        if (response && response.ok) {
            var copy = response.clone();
            caches.open(CACHE).then(function (cache) { cache.put(event.request, copy); });
        }
        return response;
    }).catch(function () {
        return caches.match(event.request).then(function (cached) {
            return cached || caches.match('./index.html');
        });
    }));
});
