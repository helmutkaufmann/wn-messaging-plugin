// What this device keeps in its own browser storage: the messages it received
// and its subscription. Used by the service worker and by the inbox page.
var inbox = (function () {
    var KEEP = 500;

    function store(mode, work, name) {
        name = name || 'messages';

        return new Promise(function (resolve, reject) {
            var open = indexedDB.open('messaging', 2);
            open.onupgradeneeded = function () {
                var stores = open.result.objectStoreNames;
                if (!stores.contains('messages')) {
                    open.result.createObjectStore('messages', { keyPath: 'id', autoIncrement: true });
                }
                if (!stores.contains('device')) {
                    open.result.createObjectStore('device', { keyPath: 'id' });
                }
            };
            open.onerror = function () { reject(open.error); };
            open.onsuccess = function () {
                var db = open.result;
                var transaction = db.transaction(name, mode);
                var result = work(transaction.objectStore(name));
                transaction.oncomplete = function () { db.close(); resolve(result && result.result); };
                transaction.onerror = function () { db.close(); reject(transaction.error); };
            };
        });
    }

    function remembered() {
        return store('readonly', function (d) { return d.get('subscription'); }, 'device');
    }

    // The number on the app's icon: what arrived since the app was last on screen
    function seenAt() {
        return store('readonly', function (d) { return d.get('seen'); }, 'device')
            .then(function (row) { return row ? row.time : null; });
    }

    function markSeen(time) {
        return store('readwrite', function (d) { d.put({ id: 'seen', time: time || Date.now() }); }, 'device')
            .then(badge);
    }

    // Before the first count, so that older messages are not all counted as unread
    function startCounting(time) {
        return seenAt().then(function (seen) { return seen === null ? markSeen(time - 1) : null; });
    }

    function unread() {
        return Promise.all([seenAt(), store('readonly', function (m) { return m.getAll(); })]).then(function (found) {
            if (found[0] === null) { return 0; }
            return found[1].filter(function (message) { return message.time > found[0]; }).length;
        });
    }

    // Not every browser has a number on the icon
    function badge() {
        if (!navigator.setAppBadge) { return Promise.resolve(); }

        return unread().then(function (count) {
            return count ? navigator.setAppBadge(count) : navigator.clearAppBadge();
        }).catch(function () {});
    }

    function remember(subscription) {
        var row = {
            id: 'subscription',
            endpoint: subscription.endpoint,
            key: subscription.options && subscription.options.applicationServerKey
        };
        return store('readwrite', function (d) { d.put(row); }, 'device');
    }

    // A browser may replace a subscription. The site is then told the new one,
    // proven by the old address, which only this device and the site know.
    // Resolves to "ok", "renewed", "gone" (the site removed the device) or "none".
    function renew(pushManager, url, replaced) {
        return Promise.all([remembered(), pushManager.getSubscription()]).then(function (found) {
            var old = found[0] || (replaced && { endpoint: replaced.endpoint, key: replaced.options.applicationServerKey });
            var current = found[1];

            if (!old) {
                return current ? remember(current).then(function () { return 'ok'; }) : 'none';
            }
            if (current && current.endpoint === old.endpoint) {
                return found[0] ? 'ok' : remember(current).then(function () { return 'ok'; });
            }

            var subscribed = current
                ? Promise.resolve(current)
                : pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: old.key });

            return subscribed.then(function (subscription) {
                var data = subscription.toJSON();
                data.old = old.endpoint;

                return fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(data)
                }).then(function (response) {
                    if (response.status === 410) { return 'gone'; }
                    if (!response.ok) { throw new Error('HTTP ' + response.status); }

                    return remember(subscription).then(function () { return 'renewed'; });
                });
            });
        });
    }

    return {
        // The parts of a long message become one entry. Resolves to what is stored.
        add: function (message) {
            return store('readwrite', function (messages) {
                var stored = { result: message };

                function prune() {
                    var keys = messages.getAllKeys();
                    keys.onsuccess = function () {
                        keys.result.slice(0, -KEEP).forEach(function (key) { messages.delete(key); });
                    };
                }

                if (!message.part) {
                    messages.add(message);
                    prune();
                    return stored;
                }

                // Read and written in one transaction, so that parts arriving together do not get lost
                var all = messages.getAll();
                all.onsuccess = function () {
                    var whole = all.result.filter(function (one) { return one.group === message.group; })[0]
                        || { group: message.group, total: message.total, parts: {} };
                    whole.parts[message.part] = { body: message.body, before: message.before };
                    whole.url = message.url;
                    whole.time = message.time;

                    // A part still missing shows as an ellipsis
                    whole.body = '';
                    for (var i = 1; i <= whole.total; i++) {
                        var part = whole.parts[i];
                        whole.body += (i > 1 ? (part ? part.before : ' ') : '') + (part ? part.body : '\u2026');
                    }

                    // The title says that it came in parts, and how many are here so far
                    var got = Object.keys(whole.parts).length;
                    var mark = got < whole.total ? '(' + got + ' of ' + whole.total + ' parts)' : '(' + whole.total + ' parts)';
                    whole.title = (message.title.replace(/ ?\(\d+\/\d+\)$/, '') + ' ' + mark).trim();

                    messages.put(whole);
                    stored.result = whole;
                    prune();
                };
                return stored;
            });
        },
        all: function () {
            return store('readonly', function (messages) { return messages.getAll(); })
                .then(function (list) { return list.reverse(); });
        },
        remove: function (id) { return store('readwrite', function (m) { m.delete(id); }); },
        clear: function () { return store('readwrite', function (m) { m.clear(); }); },
        markSeen: markSeen,
        startCounting: startCounting,
        unread: unread,
        badge: badge,
        remember: remember,
        renew: renew
    };
})();
