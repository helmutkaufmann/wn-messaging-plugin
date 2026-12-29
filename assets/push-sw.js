self.addEventListener('push', function (event) {
    var data = {};
    try { data = event.data.json(); } catch (e) {}

    // iOS requires that every push shows a notification
    event.waitUntil(Promise.all([
        self.registration.showNotification(data.title || 'Message', {
            body: data.body || '',
            data: { url: data.url || '/' }
        }),
        confirmReceipt()
    ]));
});

// Tells the site that this device still receives, so that dead ones can be found
function confirmReceipt() {
    return self.registration.pushManager.getSubscription().then(function (subscription) {
        if (!subscription) { return; }

        return fetch('push/received', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ endpoint: subscription.endpoint })
        });
    }).catch(function () {});
}

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    event.waitUntil(clients.openWindow(event.notification.data.url));
});
