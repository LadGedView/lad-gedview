/* fix20: minimal service worker for PhpGedView (installable web app + offline fallback).
   - static assets (css, js, images, themes): cache first, then network
   - pages (HTML/PHP): network first; pages are NOT stored (they may contain private data)
   - POST, login, edit and admin requests are never handled
   Scope: the folder containing this file (AGedView/). Requires HTTPS (or localhost). */
var VERSION = 'lad-5.0-v5'; // LAD GedView 5.0
var STATIC_CACHE = VERSION + '-static';
var OFFLINE_URL = 'offline.html';
var PRECACHE = [OFFLINE_URL, 'images/pwa/icon-192.png', 'images/pwa/icon-512.png'];

self.addEventListener('install', function (event) {
	event.waitUntil(caches.open(STATIC_CACHE).then(function (cache) {
		return cache.addAll(PRECACHE);
	}).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
	event.waitUntil(caches.keys().then(function (keys) {
		return Promise.all(keys.map(function (k) {
			if ((k.indexOf('pgv-fix20-') === 0 || k.indexOf('pgv-fix21-') === 0 || k.indexOf('pgv-fix22-') === 0 || k.indexOf('pgv-fix23-') === 0 || k.indexOf('pgv-fix24-') === 0 || k.indexOf('lad-') === 0) && k !== STATIC_CACHE) return caches.delete(k);
		}));
	}).then(function () { return self.clients.claim(); }));
});

function isStatic(url) {
	return /\.(css|js|png|gif|jpe?g|webp|svg|ico|woff2?|ttf)$/i.test(url.pathname) &&
		url.pathname.indexOf('/media/') === -1; // media files can be private: do not cache them
}

var PRIVATE = /(login|logout|edit|admin|delete|upload|addmedia|addnew|message|downloadbackup|downloadgedcom|config|manage|user)/i;

self.addEventListener('fetch', function (event) {
	var req = event.request;
	if (req.method !== 'GET') return;
	var url = new URL(req.url);
	if (url.origin !== self.location.origin) return;
	if (PRIVATE.test(url.pathname.split('/').pop() || '')) return;

	if (isStatic(url)) {
		event.respondWith(caches.open(STATIC_CACHE).then(function (cache) {
			return cache.match(req).then(function (hit) {
				if (hit) return hit;
				return fetch(req).then(function (res) {
					if (res && res.ok && res.type === 'basic') cache.put(req, res.clone());
					return res;
				});
			});
		}));
		return;
	}

	var isPage = req.mode === 'navigate' || (req.headers.get('accept') || '').indexOf('text/html') !== -1;
	if (isPage) {
		event.respondWith(fetch(req).catch(function () {
			return caches.match(OFFLINE_URL).then(function (r) {
				return r || new Response('Offline', { status: 503, headers: { 'Content-Type': 'text/plain' } });
			});
		}));
	}
});
