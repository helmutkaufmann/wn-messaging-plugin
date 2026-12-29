<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Notifications</title>
    <?php if ($valid): ?><link rel="manifest" href="<?= e(url("messaging/push/$token/manifest.json")) ?>"><?php endif ?>
    <style>
        body { font: 17px/1.5 system-ui, sans-serif; max-width: 28rem; margin: 3rem auto; padding: 0 1rem; }
        input, button { font: inherit; width: 100%; box-sizing: border-box; padding: .7rem; margin: .4rem 0; }
    </style>
</head>
<body>
    <h1>Notifications</h1>
<?php if (!$valid): ?>
    <p>This link has been used or is older than an hour. Devices already added keep receiving messages.</p>
    <p>To add one, make a new link in the backend under <em>Settings &gt; Messaging settings &gt; Web Push</em>.</p>
<?php else: ?>
    <div id="ios" hidden>
        <p>On iPhone and iPad, first put this page on the Home Screen: tap <strong>Share</strong>,
        then <strong>Add to Home Screen</strong>, and open it from there.</p>
    </div>
    <form id="form" hidden>
        <label for="name">Name of this device</label>
        <input id="name" maxlength="100" required>
        <button>Allow notifications</button>
    </form>
    <p id="status" role="status"></p>
    <script>
    (function () {
        var form = document.getElementById('form');
        var status = document.getElementById('status');
        var ios = /iPhone|iPad|iPod/.test(navigator.userAgent);
        var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

        if (!supported) {
            if (ios) { document.getElementById('ios').hidden = false; }
            else { status.textContent = 'This browser cannot receive Web Push.'; }
            return;
        }

        form.hidden = false;
        document.getElementById('name').value = ios ? 'iPhone' : (/Android/.test(navigator.userAgent) ? 'Android' : 'Computer');

        function key(base64) {
            var raw = atob((base64 + '==='.slice((base64.length + 3) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
            return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
        }

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            status.textContent = 'Please wait…';
            try {
                if (await Notification.requestPermission() !== 'granted') {
                    throw new Error('Notifications were not allowed.');
                }
                await navigator.serviceWorker.register(<?= json_encode(url('messaging/push-sw.js')) ?>);
                var registration = await navigator.serviceWorker.getRegistration(<?= json_encode(url('messaging') . '/') ?>);
                for (var i = 0; i < 50 && !registration.active; i++) {
                    await new Promise(function (r) { setTimeout(r, 100); });
                }
                var subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: key(<?= json_encode($publicKey) ?>)
                });
                var data = subscription.toJSON();
                data.name = document.getElementById('name').value;
                var response = await fetch(<?= json_encode(url("messaging/push/$token")) ?>, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(data)
                });
                if (!response.ok) { throw new Error('The link is no longer valid.'); }
                form.hidden = true;
                status.textContent = 'Done. This device now receives messages.';
            } catch (error) {
                status.textContent = 'Not added: ' + error.message;
            }
        });
    })();
    </script>
<?php endif ?>
</body>
</html>
