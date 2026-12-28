self.addEventListener('install', function(event) {
    console.log('[Service Worker] Installing');
    self.skipWaiting();
});

self.addEventListener('activate', function(event) {
    console.log('[Service Worker] Activating');
    event.waitUntil(
        Promise.all([
            self.clients.claim(),
            self.registration.navigationPreload
                ? self.registration.navigationPreload.disable().catch(function() {})
                : Promise.resolve(),
        ])
    );
});

self.addEventListener('push', function(event) {
    let data;
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        console.error('Invalid JSON payload', e);
        data = { title: 'Notifikasi Sistem', body: 'Ada update baru' };
    }

    const title = data.title || 'Notifikasi Baru';
    const options = {
        body: data.body || 'Klik untuk melihat detail',
        icon: data.icon || '/icons/icon-192x192.png',
        badge: data.badge || '/icons/badge-96x96.png',
        data: data.data || {},
        actions: data.actions || [],
        vibrate: data.vibrate || [200, 100, 200],
        requireInteraction: data.requireInteraction || false,
        tag: data.tag || 'notif-' + Date.now(),
        renotify: data.renotify !== false,
        silent: data.silent || false,
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function(event) {
    console.log('[Service Worker] Notification click received');
    event.notification.close();

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then(function(clientList) {
                const url = event.notification.data?.path || '/';
                const fullUrl = new URL(url, self.location.origin).href;

                if (clientList.length > 0) {
                    let webClient = clientList.find(c => 'focus' in c);
                    if (webClient) {
                        webClient.focus();
                        if (event.action) {
                            webClient.postMessage({
                                action: event.action,
                                notification: event.notification
                            });
                        }
                        return;
                    }
                }

                if (event.action === 'view' || !event.action) {
                    return clients.openWindow(fullUrl);
                }
            })
    );
});

self.addEventListener('notificationclose', function(event) {
    console.log('[Service Worker] Notification closed');
});

const BYPASS_AUTH_PATHS = ['/logout', '/login', '/csrf-token', '/session/keep-alive', '/forum/logout'];

self.addEventListener('fetch', function(event) {
    // Jangan pernah mengintersep request non-GET (POST /logout, form submit, PUT, DELETE, dll.)
    if (event.request.method !== 'GET') {
        return;
    }

    const requestUrl = new URL(event.request.url);
    if (requestUrl.origin !== self.location.origin) {
        return;
    }

    if (BYPASS_AUTH_PATHS.some(function(path) { return requestUrl.pathname === path; })) {
        return;
    }

    const acceptHeader = event.request.headers.get('accept') || '';
    if (event.request.mode === 'navigate' || acceptHeader.includes('text/html')) {
        event.respondWith(
            fetch(event.request).catch(function(error) {
                return caches.match(event.request).then(function(cachedResponse) {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    throw error;
                });
            })
        );
    }
});
