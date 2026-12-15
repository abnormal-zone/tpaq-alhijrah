/*
 * Service worker portal wali santri TPAQ Al-Hijrah.
 * Halaman selalu diambil dari internet (data anak tidak disimpan di HP).
 * Hanya berkas tampilan (CSS, logo) yang disimpan, plus satu halaman "tidak ada koneksi".
 */
const VERSI = 'wali-v2';
const BERKAS = ['/wali-offline.html', '/css/app.css?v=17', '/logo-128.png', '/logo-192.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSI).then((c) => c.addAll(BERKAS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((kunci) => Promise.all(kunci.filter((k) => k.startsWith('wali-') && k !== VERSI).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;

  // Halaman: internet dulu; bila gagal tampilkan halaman "tidak ada koneksi".
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/wali-offline.html')));
    return;
  }

  // CSS dan logo: pakai simpanan bila ada.
  const url = new URL(req.url);
  if (url.origin === location.origin && BERKAS.includes(url.pathname + url.search)) {
    e.respondWith(caches.match(req).then((r) => r || fetch(req)));
  }
});
