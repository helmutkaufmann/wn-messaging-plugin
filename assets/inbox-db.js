// The messages received on this device, kept in its own browser storage.
// Used by the service worker and by the inbox page.
var inbox = (function () {
    var KEEP = 500;

    function store(mode, work) {
        return new Promise(function (resolve, reject) {
            var open = indexedDB.open('messaging', 1);
            open.onupgradeneeded = function () {
                open.result.createObjectStore('messages', { keyPath: 'id', autoIncrement: true });
            };
            open.onerror = function () { reject(open.error); };
            open.onsuccess = function () {
                var db = open.result;
                var transaction = db.transaction('messages', mode);
                var result = work(transaction.objectStore('messages'));
                transaction.oncomplete = function () { db.close(); resolve(result && result.result); };
                transaction.onerror = function () { db.close(); reject(transaction.error); };
            };
        });
    }

    return {
        add: function (message) {
            return store('readwrite', function (messages) {
                messages.add(message);
                var keys = messages.getAllKeys();
                keys.onsuccess = function () {
                    keys.result.slice(0, -KEEP).forEach(function (key) { messages.delete(key); });
                };
            });
        },
        all: function () {
            return store('readonly', function (messages) { return messages.getAll(); })
                .then(function (list) { return list.reverse(); });
        },
        remove: function (id) { return store('readwrite', function (m) { m.delete(id); }); },
        clear: function () { return store('readwrite', function (m) { m.clear(); }); }
    };
})();
