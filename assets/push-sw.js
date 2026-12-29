self.addEventListener('push', function (event) {
    var data = {};
    try { data = event.data.json(); } catch (e) {}

    // iOS requires that every push shows a notification
    event.waitUntil(self.registration.showNotification(data.title || 'Message', {
        body: data.body || '',
        data: { url: data.url || '/' }
    }));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    event.waitUntil(clients.openWindow(event.notification.data.url));
});
