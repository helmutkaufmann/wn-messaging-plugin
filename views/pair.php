<?php $app = \Mercator\Messaging\Classes\Push::appName() ?>
<?php $asset = fn ($file) => url('plugins/mercator/messaging/assets/images/' . $file) ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?= e($app) ?>">
    <title><?= e($app) ?></title>
    <link rel="icon" type="image/png" href="<?= e($asset('app-192.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e($asset('app-180.png')) ?>">
    <?php if ($token): ?><link rel="manifest" href="<?= e(url("messaging/push/$token/manifest.json")) ?>"><?php endif ?>
    <meta name="theme-color" content="#f2f2f7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)">
    <script>
    try {
        var theme = localStorage.getItem('theme');
        if (theme === 'light' || theme === 'dark') { document.documentElement.dataset.theme = theme; }
    } catch (e) {}
    </script>
    <style>
        /* Neutral, as the phone's own apps are; blue for what can be tapped */
        :root { color-scheme: light; --brand: #007aff; --bg: #f2f2f7; --card: #fff; --pick: #fff; --text: #111;
            --muted: #6e6e73; --line: rgba(0, 0, 0, .06); --shadow: 0 1px 3px rgba(0, 0, 0, .06); }
        /* Dark as the phone is, unless light or dark was chosen in the app */
        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) { --brand: #0a84ff; --bg: #000; --card: #1c1c1e; --pick: #48484a; --text: #f2f2f7; --muted: #8e8e93; --line: rgba(255, 255, 255, .06); --shadow: none; color-scheme: dark; }
        }
        :root[data-theme="dark"] { --brand: #0a84ff; --bg: #000; --card: #1c1c1e; --pick: #48484a; --text: #f2f2f7; --muted: #8e8e93; --line: rgba(255, 255, 255, .06); --shadow: none; color-scheme: dark; }
        [hidden] { display: none !important; }
        #status:empty { display: none; }
        body { font: 17px/1.45 system-ui, sans-serif; max-width: 34rem; margin: 0 auto; background: var(--bg); color: var(--text);
            padding: 0 1rem calc(1rem + env(safe-area-inset-bottom));
            /* At least the height of the screen, so the notice sits at its bottom */
            box-sizing: border-box; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; }
        a { color: var(--brand); }
        input, button { font: inherit; box-sizing: border-box; }
        .top { position: sticky; top: 0; z-index: 1; background: var(--bg); margin: 0 -1rem; padding: calc(1rem + env(safe-area-inset-top)) 1rem .7rem; }
        header { display: flex; align-items: center; gap: .6rem; min-height: 2.4rem; }
        header img { width: 1.45rem; height: 1.45rem; border-radius: 6px; }
        h1 { font-size: 1.5rem; margin: 0; flex: 1; }
        #search { width: 100%; margin-top: .7rem; padding: .55rem .8rem; border: 1px solid var(--line); border-radius: 10px; background: var(--card); color: var(--text); }
        .icon { display: inline-flex; align-items: center; justify-content: center; width: 2.4rem; height: 2.4rem; border: 0;
            border-radius: 50%; background: none; color: var(--brand); cursor: pointer; }
        .icon svg { width: 1.25rem; height: 1.25rem; }
        #form input, #form button { width: 100%; padding: .7rem; margin: .4rem 0; border-radius: 10px; border: 1px solid var(--line); }
        #form button { background: var(--brand); color: #fff; border: 0; }
        h3 { font-size: .8rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); margin: 1rem 0 .5rem .2rem; }
        article { background: var(--card); box-shadow: var(--shadow); border: 1px solid var(--line); border-radius: 14px; padding: .75rem 1rem; margin-bottom: .6rem; }
        .head { display: flex; align-items: baseline; gap: .5rem; }
        .head h2 { font-size: .8rem; font-weight: 500; color: var(--muted); margin: 0; flex: 1; overflow-wrap: anywhere; }
        .head time { font-size: .8rem; color: var(--muted); }
        .head h2.title { font-size: 1rem; font-weight: 700; color: inherit; }
        .new .head h2::before { content: ""; display: inline-block; width: .55rem; height: .55rem; margin-right: .45rem; border-radius: 50%; background: var(--brand); vertical-align: .08em; }
        article p { margin: 0; white-space: pre-wrap; overflow-wrap: anywhere; }
        .text { flex: 1; min-width: 0; }
        /* Three lines; the fading says there is more */
        article p.folded { max-height: 4.35em; overflow: hidden; -webkit-mask-image: linear-gradient(#000 60%, transparent); mask-image: linear-gradient(#000 60%, transparent); }
        article p.foldable { cursor: pointer; }
        .more { border: 0; background: none; padding: .2rem 0 0; font-size: .8rem; color: var(--brand); cursor: pointer; }
        /* The bin sits on the last line of the text */
        .body { display: flex; align-items: flex-end; gap: .4rem; margin-top: .25rem; }
        .actions { display: flex; margin: 0 -.55rem -.45rem 0; }
        .actions .icon { color: var(--muted); width: 2.1rem; height: 2.1rem; }
        .actions .icon svg { width: 1.1rem; height: 1.1rem; }
        #notice { position: fixed; left: 50%; transform: translateX(-50%); bottom: calc(1rem + env(safe-area-inset-bottom)); z-index: 2;
            display: flex; align-items: center; gap: 1rem; white-space: nowrap; padding: .6rem 1rem; border-radius: 12px; font-size: .9rem;
            background: #2c2c2e; color: #fff; box-shadow: 0 4px 16px rgba(0, 0, 0, .3); }
        #notice button { border: 0; background: none; padding: 0; color: #64b5ff; font-weight: 600; cursor: pointer; }
        #clear { color: var(--muted); }
        /* Holding a message copies it, so a finger must not select text instead */
        @media (pointer: coarse) { article { -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; } article a { -webkit-touch-callout: default; } }
        .blank { text-align: center; color: var(--muted); padding-top: 4rem; }
        .blank img { width: 96px; height: 96px; border-radius: 22px; opacity: .3; filter: grayscale(.4); }
        .plain { align-self: flex-start; background: none; border: 0; padding: .3rem 0; color: var(--brand); cursor: pointer; }
        .copyright { margin-top: auto; padding-top: 2rem; display: flex; flex-direction: column; align-items: center; gap: .9rem; font-size: .75rem; color: var(--muted); }
        .themes { display: flex; gap: 2px; padding: 2px; border-radius: 9px; background: rgba(128, 128, 128, .14); }
        .themes button { border: 0; border-radius: 7px; min-width: 4.5rem; padding: .3rem .6rem; background: none; color: var(--muted); font-size: .75rem; cursor: pointer; }
        .themes button[aria-pressed="true"] { background: var(--pick); color: var(--text); box-shadow: 0 1px 3px rgba(0, 0, 0, .18); }
        .copyright a { color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: .35em; }
        .copyright a svg { width: 1em; height: 1em; }
        #ios ol { padding-left: 1.4em; }
        #ios li { margin: .6em 0; }
    </style>
</head>
<body>
    <div class="top">
        <header>
            <img src="<?= e($asset('app-192.png')) ?>" alt=""><h1><?= e($app) ?></h1>
            <button type="button" class="icon" id="clear" title="Delete all" aria-label="Delete all" hidden></button>
        </header>
        <input type="search" id="search" placeholder="Search" aria-label="Search messages" autocomplete="off" hidden>
    </div>

    <div id="ios" hidden>
        <p>To receive messages on an iPhone or iPad:</p>
        <ol>
            <li>Tap <strong>Share</strong>, then <strong>Add to Home Screen</strong>.</li>
            <li>Open the new icon on the Home Screen.</li>
            <li>Enter a name for this device and tap <strong>Allow notifications</strong>.</li>
            <li>Close the app and open it once more.</li>
        </ol>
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
        <div class="blank" id="empty">
            <img src="<?= e($asset('app-192.png')) ?>" alt="">
            <p>No messages yet.<br>New ones appear here.</p>
        </div>
        <p class="blank" id="nomatch" hidden>Nothing found.</p>
    </div>

    <div id="notice" role="status" hidden><span></span><button type="button"></button></div>

    <footer class="copyright">
        <div class="themes" id="themes" role="group" aria-label="Appearance">
            <button type="button" data-choice="auto">Auto</button>
            <button type="button" data-choice="light">Light</button>
            <button type="button" data-choice="dark">Dark</button>
        </div>
        <a href="https://mercator.li" target="_blank" rel="noopener">&copy; 2026 Helmut Kaufmann<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/></svg></a>
    </footer>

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

        // Fixed drawings, never anything from a message
        function icon(path) {
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + path + '"/></svg>';
        }
        var BIN = icon('M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5');
        var OPEN = icon('M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3');

        // Auto is as the phone is set
        function paint() {
            var theme = document.documentElement.dataset.theme || 'auto';
            $('themes').querySelectorAll('button').forEach(function (choice) {
                choice.setAttribute('aria-pressed', String(choice.dataset.choice === theme));
            });
            // The bar around the page follows too
            document.querySelectorAll('meta[name="theme-color"]').forEach(function (meta) {
                var own = meta.media.indexOf('dark') >= 0 ? 'dark' : 'light';
                meta.content = (theme === 'auto' ? own : theme) === 'dark' ? '#000000' : '#f2f2f7';
            });
        }
        // A list being emptied, so it is not taken for the bin of one message
        $('clear').innerHTML = icon('M11 12H3M16 6H3M16 18H3M19 10l-4 4M15 10l4 4');
        $('themes').onclick = function (event) {
            var choice = event.target.dataset.choice;
            if (!choice) { return; }
            if (choice === 'auto') { delete document.documentElement.dataset.theme; }
            else { document.documentElement.dataset.theme = choice; }
            try { localStorage.setItem('theme', choice); } catch (e) {}
            paint();
        };
        paint();

        // Messages that came after the app was last looked at are marked as new
        var seen = Date.now();
        try {
            seen = Number(localStorage.getItem('seen')) || seen;
        } catch (e) {}
        function remember() {
            try { localStorage.setItem('seen', Date.now()); } catch (e) {}
        }
        function leave() { remember(); seen = Date.now(); }
        // On screen means read: the number on the app's icon goes
        function read() { if (!document.hidden) { inbox.markSeen().catch(function () {}); } }
        window.addEventListener('pagehide', remember);

        function day(time) {
            var date = new Date(time), today = new Date(), yesterday = new Date();
            yesterday.setDate(today.getDate() - 1);
            if (date.toDateString() === today.toDateString()) { return 'Today'; }
            if (date.toDateString() === yesterday.toDateString()) { return 'Yesterday'; }

            var format = { weekday: 'long', day: 'numeric', month: 'long' };
            if (date.getFullYear() !== today.getFullYear()) { format.year = 'numeric'; }
            return date.toLocaleDateString(undefined, format);
        }

        // Web and email addresses and phone numbers become links; everything else stays plain
        // text. Without http or www only common endings count, so that file names stay text.
        // A number counts as a phone number if it starts with + or 0 and has 9 to 15 digits.
        function linked(text, parent) {
            var address = /([a-z0-9äöü._%+-]+@(?:[a-z0-9äöü-]+\.)+[a-z]{2,})|\b(?:(?:https?:\/\/|www\.)[^\s<>"]+|(?:[a-z0-9äöü-]+\.)+(?:li|ch|at|de|fr|it|eu|uk|com|net|org|info|io|app|dev|ai|me|co)(?![\w@-]|\.\w)(?:[\/?#:][^\s<>"]*)?)|((?:\+|\b0)(?:[ \u00a0\/-]?\(?\d\)?){8,})/gi;
            var done = 0, found;
            while ((found = address.exec(text))) {
                var shown = found[0].replace(/[.,;:!?'’”)\]}]+$/, ''), href;
                var before = text.charAt(found.index - 1), after = text.charAt(found.index + found[0].length);
                if (found[1]) {
                    href = 'mailto:' + shown;
                } else if (found[2]) {
                    // "(0)" is left out after a country code
                    var number = /^(\+|00)/.test(shown) ? shown.replace('(0)', '') : shown;
                    number = number.replace(/[^\d+]/g, '');
                    var digits = number.replace('+', '').length;
                    if (digits < 9 || digits > 15 || /[\w.+,:\/-]/.test(before) || /^[\w]|^[.,:]\d/.test(text.slice(found.index + found[0].length))) { continue; }
                    shown = found[0];
                    href = 'tel:' + number;
                } else if (/^https?:/i.test(shown)) {
                    href = shown;
                } else {
                    // Not the tail of a longer word
                    if (/[@.\w\/\\äöü-]/i.test(before)) { continue; }
                    href = 'https://' + shown;
                }
                parent.appendChild(document.createTextNode(text.slice(done, found.index)));
                var link = element('a', shown, parent);
                link.href = href;
                if (href.indexOf('http') === 0) {
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                }
                done = found.index + shown.length;
            }
            parent.appendChild(document.createTextNode(text.slice(done)));
        }

        function button(parent, title, drawing, action) {
            var node = element('button', '', parent);
            node.type = 'button';
            node.className = 'icon';
            node.title = title;
            node.setAttribute('aria-label', title);
            node.innerHTML = drawing;
            node.onclick = action;
        }

        // Long messages show their beginning until touched; what was opened stays open
        var opened = new Set();
        function fold(paragraph, id, parent) {
            // Up to five lines are shown whole: hiding a line or two is not worth a touch
            if (paragraph.scrollHeight <= parseFloat(getComputedStyle(paragraph).lineHeight) * 5 + 2) { return; }

            var more = element('button', '', parent);
            more.type = 'button';
            more.className = 'more';
            function set(open) {
                paragraph.className = open ? 'foldable' : 'folded foldable';
                more.textContent = open ? 'Less' : 'More';
                more.setAttribute('aria-expanded', String(open));
                if (open) { opened.add(id); } else { opened.delete(id); }
            }
            function toggle() { set(!opened.has(id)); }
            more.onclick = toggle;
            paragraph.onclick = function (event) {
                // Not on a link, nor while text is being selected
                if (event.target.closest('a') || String(window.getSelection())) { return; }
                toggle();
            };
            set(opened.has(id));
        }

        // A short bar at the bottom, with a button if something can be done
        var hiding;
        function notice(text, label, action, gone) {
            var bar = $('notice'), button = bar.querySelector('button');
            bar.querySelector('span').textContent = text;
            button.hidden = !label;
            button.textContent = label || '';
            button.onclick = function () { clearTimeout(hiding); bar.hidden = true; action(); };
            bar.hidden = false;
            clearTimeout(hiding);
            hiding = setTimeout(function () { bar.hidden = true; if (gone) { gone(); } }, label ? 6000 : 1500);
        }

        // What was just deleted comes back with Undo, as long as the bar shows
        var deleted = [];
        function forget() { deleted = []; }
        function offerUndo() {
            show(true);
            notice(deleted.length > 1 ? deleted.length + ' deleted' : 'Deleted', 'Undo', function () {
                Promise.all(deleted.map(function (one) { return inbox.add(one); })).then(function () { forget(); show(true); });
            }, forget);
        }
        function erase(message) {
            inbox.remove(message.id).then(function () {
                deleted.push(message);
                offerUndo();
            });
        }

        // Held for half a second, a message is copied. Copying is only allowed as the finger lifts.
        function holdToCopy(article, text) {
            var since = 0, x = 0, y = 0, held = false;
            article.addEventListener('pointerdown', function (event) {
                held = false;
                since = event.pointerType === 'touch' && !event.target.closest('a, button') ? Date.now() : 0;
                x = event.clientX;
                y = event.clientY;
            });
            article.addEventListener('pointercancel', function () { since = 0; });
            article.addEventListener('pointerup', function (event) {
                // Not while scrolling
                if (!since || Date.now() - since < 500 || Math.abs(event.clientX - x) + Math.abs(event.clientY - y) > 12) { return; }
                held = true;
                if (!navigator.clipboard) { return; }
                navigator.clipboard.writeText(text)
                    .then(function () { forget(); notice('Copied'); })
                    .catch(function () { notice('Could not copy'); });
            });
            // Holding must not also open or close the message
            article.addEventListener('click', function (event) {
                if (held) { held = false; event.stopPropagation(); }
            }, true);
        }

        // Text is set as text, never as HTML
        function show(registered) {
            return inbox.all().then(function (messages) {
                if (!registered && !messages.length) { return false; }

                // Searching is only worth the space once the list is long
                var field = $('search');
                field.hidden = messages.length <= 8 && !field.value;
                var words = field.value.toLowerCase().split(/\s+/).filter(Boolean);
                var found = messages.filter(function (message) {
                    var text = (message.title + ' ' + message.body).toLowerCase();
                    return words.every(function (word) { return text.indexOf(word) >= 0; });
                });

                $('inbox').hidden = false;
                $('list').replaceChildren();
                $('empty').hidden = messages.length > 0;
                $('nomatch').hidden = !messages.length || found.length > 0;
                $('clear').hidden = messages.length === 0;

                var heading = null;
                found.forEach(function (message) {
                    if (day(message.time) !== heading) {
                        heading = day(message.time);
                        element('h3', heading, $('list'));
                    }

                    var article = element('article', '', $('list'));
                    if (message.time > seen) { article.className = 'new'; }

                    var head = element('div', '', article);
                    head.className = 'head';
                    // A title is the heading. Messages from before may carry the site's name, which
                    // says nothing in the site's app, so only a count of parts is kept of it.
                    var count = (message.title.match(/ ?\((\d+\/\d+|(\d+ of )?\d+ parts)\)$/) || [''])[0];
                    var base = message.title.slice(0, message.title.length - count.length);
                    var named = base !== '' && base !== location.hostname;
                    element('h2', base === location.hostname ? count.trim() : message.title, head).className = named ? 'title' : '';
                    element('time', new Date(message.time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }), head);
                    var body = element('div', '', article);
                    body.className = 'body';
                    var text = element('div', '', body);
                    text.className = 'text';
                    var paragraph = element('p', '', text);
                    linked(message.body, paragraph);
                    fold(paragraph, message.id, text);

                    var actions = element('div', '', body);
                    actions.className = 'actions';
                    if (/^https?:\/\//.test(message.url || '')) {
                        button(actions, 'Open', OPEN, function () { window.open(message.url, '_blank', 'noopener'); });
                    }
                    button(actions, 'Delete', BIN, function () { erase(message); });
                    holdToCopy(article, named ? message.title + '\n' + message.body : message.body);
                });
                return true;
            });
        }

        $('search').addEventListener('input', function () { show(true); });
        $('clear').onclick = function () {
            if (confirm('Delete all messages on this device?')) {
                $('search').value = '';
                inbox.all().then(function (messages) {
                    return inbox.clear().then(function () {
                        deleted = deleted.concat(messages);
                        offerUndo();
                    });
                });
            }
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
            if (document.hidden) { leave(); return; }
            read();
            if (!$('inbox').hidden) { show(true); }
            checkForUpdate();
        });
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', function () { show(true); read(); });
        }

        async function start() {
            if (!document.hidden) { setTimeout(remember, 1000); }
            read();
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
                $('status').textContent = 'Done. Now close the app and open it once more to start receiving messages.';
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
