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
    if (data.group) {
        message.group = data.group;
        message.part = data.part;
        message.total = data.total;
        message.before = data.before;
    }

    // Stored first, as a part of a long message is joined with those already here
    var stored = inbox.startCounting(message.time)
        .then(function () { return inbox.add(message); })
        .catch(function () {});

    // iOS requires that every push shows a notification. Where the system replaces one with the
    // same tag, a long message stays one notification; else the newest shows all there is so far.
    event.waitUntil(Promise.all([
        stored.then(function (whole) {
            var shown = whole || message;
            return self.registration.showNotification(shown.title, {
                body: shown.body,
                icon: data.icon,
                tag: data.group,
                data: { url: shown.url }
            });
        }),
        stored.then(inbox.badge).then(tellOpenPages).catch(function () {}),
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
