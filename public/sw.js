/* Delta Initiatives workspace service worker: receives Web Push and opens the right chat or task. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: 'Delta Initiatives', body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        self.registration.showNotification(data.title || 'Delta Initiatives', {
            body: data.body || '',
            icon: '/images/icon-512.png',
            badge: '/images/favicon-32.png',
            tag: data.tag || undefined,
            data: { url: data.url || '/admin' },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/admin', self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            for (const client of windows) {
                if (client.url.startsWith(self.location.origin + '/admin') && 'navigate' in client) {
                    return client.navigate(target).then((c) => c && c.focus());
                }
            }
            return self.clients.openWindow(target);
        }),
    );
});
