/* Offline shell for the installable web app */
const CACHE = "tilawah-v4";
const SHELL = ["./", "index.html", "css/styles.css", "css/extra.css", "css/learn.css", "js/data.js", "js/learn/learn.js", "js/learn/seerah-data.js", "js/learn/seerah.js", "js/learn/arabic-data.js", "js/learn/arabic.js", "js/offline.js", "js/app.js", "manifest.webmanifest", "icons/icon.svg"];
self.addEventListener("install", e => e.waitUntil(caches.open(CACHE).then(c => c.addAll(SHELL)).then(() => self.skipWaiting())));
self.addEventListener("activate", e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== CACHE).map(x => caches.delete(x)))).then(() => self.clients.claim())));
self.addEventListener("fetch", e => {
  const u = new URL(e.request.url);
  if (e.request.method !== "GET") return;
  if (u.origin === location.origin) { e.respondWith(caches.match(e.request).then(r => r || fetch(e.request))); return; }
  if (u.hostname.startsWith("api.")) { // API: network first, cached copy when offline
    e.respondWith(fetch(e.request).then(r => { const c = r.clone(); caches.open(CACHE).then(x => x.put(e.request, c)); return r; }).catch(() => caches.match(e.request)));
  }
});
