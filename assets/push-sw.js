importScripts('inbox-db.js');

// A new version takes over at once, not only after the app has been closed
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (event) { event.waitUntil(self.clients.claim()); });

self.addEventListener('push', function (event) {
    var data = {};
    try { data = event.data.json(); } catch (e) {}

    var message = {
        title: data.title || 'Message',
        body: data.body || '',
        url: data.url || null,
        time: Date.now()
    };

    // iOS requires that every push shows a notification
    event.waitUntil(Promise.all([
        self.registration.showNotification(message.title, {
            body: message.body,
            icon: data.icon,
            data: { url: message.url }
        }),
        inbox.startCounting(message.time)
            .then(function () { return inbox.add(message); })
            .then(inbox.badge)
            .then(tellOpenPages)
            .catch(function () {}),
        confirmReceipt()
    ]));
});

// Not every browser reports this; the app also checks when it is opened
self.addEventListener('pushsubscriptionchange', function (event) {
    event.waitUntil(inbox.renew(self.registration.pushManager, 'push/renew', event.oldSubscription).catch(function () {}));
});

function tellOpenPages() {
    return self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (pages) {
        pages.forEach(function (page) { page.postMessage('inbox'); });
    });
}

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
    // Without a link of its own, a message opens the inbox
    event.waitUntil(self.clients.openWindow(event.notification.data.url || 'inbox'));
});
