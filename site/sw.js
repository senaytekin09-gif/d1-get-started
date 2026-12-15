// Takipçim: uygulama olarak yüklenebilmek için basit servis çalışanı. Her istek ağdan gelir.
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', e => {});
