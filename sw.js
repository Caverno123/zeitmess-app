// Offline-Fähigkeit: App-Dateien werden auf dem Gerät gespeichert, damit die App
// auch ohne Internet startet. Videos, Liste und Upload laufen immer über das Netz.
const CACHE = 'flyball-zeit-v1';
const DATEIEN = ['./', 'index.html', 'mp4box.all.min.js', 'manifest.webmanifest', 'icon-180.png', 'icon-512.png'];

self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(DATEIEN)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(namen => Promise.all(namen.filter(n => n !== CACHE).map(n => caches.delete(n))))
    .then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET') return;
  if (url.pathname.includes('/videos/') || url.pathname.endsWith('.php')) return;   // immer übers Netz
  // Erst aus dem Netz (damit Updates sofort da sind), ohne Netz aus dem Speicher
  e.respondWith(
    fetch(e.request).then(antwort => {
      if (antwort.ok && (url.origin === location.origin || url.hostname.endsWith('gstatic.com') || url.hostname.endsWith('googleapis.com'))) {
        const kopie = antwort.clone();
        caches.open(CACHE).then(c => c.put(e.request, kopie));
      }
      return antwort;
    }).catch(() => caches.match(e.request).then(r => r || caches.match('index.html')))
  );
});
