<?php $asset = fn ($file) => url('plugins/mercator/messaging/assets/images/' . $file) ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Messages">
    <title>Messages</title>
    <link rel="icon" type="image/png" href="<?= e($asset('app-192.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e($asset('app-180.png')) ?>">
    <?php if ($token): ?><link rel="manifest" href="<?= e(url("messaging/push/$token/manifest.json")) ?>"><?php endif ?>
    <style>
        :root { color-scheme: light dark; --line: rgba(128, 138, 160, .3); }
        body { font: 17px/1.45 system-ui, sans-serif; max-width: 34rem; margin: 0 auto;
            padding: calc(1.5rem + env(safe-area-inset-top)) 1rem calc(2rem + env(safe-area-inset-bottom)); }
        header { display: flex; align-items: center; gap: .8rem; margin-bottom: 1.2rem; }
        header img { width: 48px; height: 48px; border-radius: 11px; }
        h1 { font-size: 1.5rem; margin: 0; }
        input, button { font: inherit; box-sizing: border-box; }
        #form input, #form button { width: 100%; padding: .7rem; margin: .4rem 0; }
        article { border: 1px solid var(--line); border-radius: 12px; padding: .8rem 1rem; margin-bottom: .7rem; }
        article h2 { font-size: 1rem; margin: 0; }
        article p { margin: .3rem 0 0; white-space: pre-wrap; overflow-wrap: anywhere; }
        article footer { display: flex; justify-content: space-between; align-items: center; margin-top: .5rem; font-size: .8rem; opacity: .7; }
        .plain { background: none; border: 0; padding: .3rem 0; color: #6366f1; cursor: pointer; }
    </style>
</head>
<body>
    <header><img src="<?= e($asset('app-192.png')) ?>" alt=""><h1>Messages</h1></header>

    <div id="ios" hidden>
        <p>On iPhone and iPad, first put this page on the Home Screen: tap <strong>Share</strong>,
        then <strong>Add to Home Screen</strong>, and open it from there.</p>
    </div>
<?php if ($valid): ?>
    <form id="form" hidden>
        <label for="name">Name of this device</label>
        <input id="name" maxlength="100" required autocomplete="off" placeholder="For example: Anna’s iPhone">
        <button>Allow notifications</button>
    </form>
<?php endif ?>
    <p id="status" role="status"></p>
    <button type="button" class="plain" id="again" hidden>Turn notifications on again</button>

    <div id="inbox" hidden>
        <div id="list"></div>
        <p id="empty">No messages yet. New ones appear here.</p>
        <button type="button" class="plain" id="clear" hidden>Delete all</button>
    </div>

    <script src="<?= e(url('messaging/inbox-db.js')) ?>"></script>
    <script>
    (function () {
        var valid = <?= $valid ? 'true' : 'false' ?>;
        var scope = <?= json_encode(url('messaging') . '/') ?>;
        var $ = function (id) { return document.getElementById(id); };
        var ios = /iPhone|iPad|iPod/.test(navigator.userAgent);
        var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

        function element(tag, text, parent) {
            var node = document.createElement(tag);
            node.textContent = text;
            return parent.appendChild(node);
        }

        // Text is set as text, never as HTML
        function show(registered) {
            return inbox.all().then(function (messages) {
                if (!registered && !messages.length) { return false; }

                $('inbox').hidden = false;
                $('list').replaceChildren();
                $('empty').hidden = messages.length > 0;
                $('clear').hidden = messages.length === 0;

                messages.forEach(function (message) {
                    var article = element('article', '', $('list'));
                    element('h2', message.title, article);
                    element('p', message.body, article);
                    var footer = element('footer', '', article);
                    element('span', new Date(message.time).toLocaleString(), footer);

                    if (/^https?:\/\//.test(message.url || '')) {
                        var link = element('a', 'Open', footer);
                        link.href = message.url;
                        link.className = 'plain';
                    }

                    var remove = element('button', 'Delete', footer);
                    remove.type = 'button';
                    remove.className = 'plain';
                    remove.onclick = function () { inbox.remove(message.id).then(function () { show(true); }); };
                });
                return true;
            });
        }

        $('clear').onclick = function () {
            if (confirm('Delete all messages on this device?')) { inbox.clear().then(function () { show(true); }); }
        };
        var version = <?= json_encode(\Mercator\Messaging\Classes\Push::appVersion()) ?>;

        // A phone often resumes the app as it was, so ask whether the site has a newer one
        function checkForUpdate() {
            if (supported) {
                navigator.serviceWorker.getRegistration(scope).then(function (registration) {
                    if (registration) { return registration.update(); }
                }).catch(function () {});
            }
            fetch(<?= json_encode(url('messaging/version')) ?>, { cache: 'no-store' })
                .then(function (response) { return response.json(); })
                .then(function (now) {
                    // Not while a name is being typed
                    var typing = $('form') && !$('form').hidden && $('name').value;
                    if (now.version && now.version !== version && !typing) { location.reload(); }
                })
                .catch(function () {});
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) { return; }
            if (!$('inbox').hidden) { show(true); }
            checkForUpdate();
        });
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', function () { show(true); });
        }

        async function start() {
            var registration = supported ? await navigator.serviceWorker.getRegistration(scope) : null;
            var subscription = registration ? await registration.pushManager.getSubscription() : null;
            if (registration) {
                registration.update().catch(function () {});
                if (!valid && Notification.permission === 'granted') { renew(registration); }
            }

            var shown = await show(!!subscription);

            if (valid && supported) {
                $('form').hidden = false;
            } else if (!supported && ios) {
                $('ios').hidden = false;
            } else if (!shown) {
                $('status').textContent = supported
                    ? 'This link has been used or is older than an hour. Make a new one in the backend under Settings > Messaging > Web Push.'
                    : 'This browser cannot receive Web Push.';
            }
        }

        function renew(registration) {
            return inbox.renew(registration.pushManager, <?= json_encode(url('messaging/push/renew')) ?>).then(function (result) {
                $('again').hidden = true;
                $('status').textContent = result === 'gone'
                    ? 'This device was removed on the site. Make a new code to add it again.'
                    : '';
            }).catch(function () {
                // Some browsers subscribe only after a tap
                $('again').hidden = false;
                $('status').textContent = 'Notifications are interrupted on this device.';
                $('again').onclick = function () { renew(registration); };
            });
        }
        start();
<?php if ($valid): ?>

        function key(base64) {
            var raw = atob((base64 + '==='.slice((base64.length + 3) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
            return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
        }

        $('form').addEventListener('submit', async function (event) {
            event.preventDefault();
            var name = $('name').value.trim();
            if (!name) {
                $('status').textContent = 'Give this device a name first.';
                $('name').focus();
                return;
            }
            $('status').textContent = 'Please wait…';
            try {
                if (await Notification.requestPermission() !== 'granted') {
                    throw new Error('Notifications were not allowed.');
                }
                await navigator.serviceWorker.register(<?= json_encode(url('messaging/push-sw.js')) ?>);
                var registration = await navigator.serviceWorker.getRegistration(scope);
                for (var i = 0; i < 50 && !registration.active; i++) {
                    await new Promise(function (r) { setTimeout(r, 100); });
                }
                var subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: key(<?= json_encode($publicKey) ?>)
                });
                var data = subscription.toJSON();
                data.name = name;
                var response = await fetch(<?= json_encode(url("messaging/push/$token")) ?>, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(data)
                });
                if (!response.ok) { throw new Error('The link is no longer valid.'); }
                await inbox.remember(subscription);
                $('form').hidden = true;
                $('status').textContent = 'Done. This device now receives messages.';
                show(true);
            } catch (error) {
                $('status').textContent = 'Not added: ' + error.message;
            }
        });
<?php endif ?>
    })();
    </script>
</body>
</html>
