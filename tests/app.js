// Run from the plugin folder: node tests/app.js
// What the app does on the device: which text becomes a link, and the number on the icon.
const fs = require('fs');
const path = require('path');
const root = path.join(__dirname, '..');

let failed = 0;
const check = (name, ok) => { console.log((ok ? 'ok   ' : 'FAIL ') + name); failed += ok ? 0 : 1; };

// --- links, taken from the page itself ---
const page = fs.readFileSync(path.join(root, 'views/pair.php'), 'utf8');
const source = page.slice(page.indexOf('function linked('), page.indexOf('function button(parent'));

function links(text) {
    const found = [];
    let out = '';
    const document = { createTextNode: (t) => { out += t; return t; } };
    const element = (tag, label) => { out += label; const a = {}; found.push(a); return a; };
    new Function('document', 'element', source + 'return linked;')(document, element)(text, { appendChild: () => {} });
    if (out !== text) { return ['text changed: ' + out]; }
    return found.map((a) => a.href);
}

const same = (name, text, expected) => check(name, JSON.stringify(links(text)) === JSON.stringify(expected));

same('a plain domain', 'mercator.li', ['https://mercator.li']);
same('a path, without the full stop', 'See obergrund.ch/advent?d=1.', ['https://obergrund.ch/advent?d=1']);
same('http and www', 'http://localhost:8000/x www.x.xyz', ['http://localhost:8000/x', 'https://www.x.xyz']);
same('brackets and capitals', '(Mercator.LI)', ['https://Mercator.LI']);
same('umlauts and ports', 'zürich.ch sub.mercator.li:8080/p', ['https://zürich.ch', 'https://sub.mercator.li:8080/p']);
same('email addresses', 'Write to anna@example.com, or john.li@example.com.', ['mailto:anna@example.com', 'mailto:john.li@example.com']);
same('phone numbers', 'Call 079 123 45 67 or +41 (0)79 123 45 67.', ['tel:0791234567', 'tel:+41791234567']);
same('more phone numbers', 'Tel: 044/123-45-67, 0041 44 123 45 67', ['tel:0441234567', 'tel:0041441234567']);
same('dates, times, versions, amounts stay text', '2026-12-30 08:12, 01.02.2026, 00.50.02, CHF 1\'250.00, 192.168.001.001', []);
same('short and very long numbers stay text', 'Code 012345, ref 0123456789012345678, A0791234567', []);
same('a number inside an address stays part of it', 'https://x.ch/0791234567', ['https://x.ch/0791234567']);
same('file names and abbreviations stay text', 'file.txt z.B. v1.2 script.php', []);
same('longer words stay text', 'mercator.lix mercator.li.bak', []);
same('no script addresses', 'javascript:alert(1) <b>x</b>', []);

// --- unread count, with a small stand-in for the browser's database ---
function database() {
    const stores = {};
    const db = {
        objectStoreNames: { contains: (n) => n in stores },
        createObjectStore: (n, o) => { stores[n] = { key: o.keyPath, next: 1, rows: new Map() }; },
        close: () => {},
        transaction(name) {
            const s = stores[name];
            const transaction = {};
            const request = (result) => {
                const r = { result };
                queueMicrotask(() => r.onsuccess && r.onsuccess());
                return r;
            };
            const put = (row) => {
                if (row[s.key] === undefined) { row[s.key] = s.next++; }
                s.rows.set(row[s.key], { ...row });
                return request(row[s.key]);
            };
            transaction.objectStore = () => ({
                add: put, put,
                get: (k) => request(s.rows.get(k)),
                getAll: () => request([...s.rows.values()]),
                getAllKeys: () => request([...s.rows.keys()]),
                delete: (k) => request(s.rows.delete(k)),
                clear: () => request(s.rows.clear()),
            });
            setTimeout(() => transaction.oncomplete && transaction.oncomplete(), 0);
            return transaction;
        },
    };
    return {
        open() {
            const r = { result: db };
            queueMicrotask(() => { if (!Object.keys(stores).length) { r.onupgradeneeded(); } r.onsuccess(); });
            return r;
        },
    };
}

(async () => {
    // --- parts of a long message, arriving out of order ---
    {
        const inbox = new Function('indexedDB', 'navigator', fs.readFileSync(path.join(root, 'assets/inbox-db.js'), 'utf8') + 'return inbox;')(database(), {});
        const part = (n, body, before) => inbox.add({ title: 'News (' + n + '/3)', body, before, group: 'g', part: n, total: 3, time: n });
        await inbox.add({ title: 'x', body: 'old', time: 0 });
        await part(3, 'three', '\n');
        const half = await part(1, 'one', '');
        check('a missing part shows as such', half.body === 'one \u2026\nthree');
        const whole = await part(2, 'two', ' ');
        const list = await inbox.all();
        check('the parts become one message', list.length === 2 && whole.body === 'one two\nthree' && whole.title === 'News (3 parts)');
        check('while parts are missing the title says so', half.title === 'News (2 of 3 parts)');
        await inbox.remove(whole.id);
        await inbox.add(whole);
        check('it can be deleted and brought back whole', (await inbox.all()).some((m) => m.body === 'one two\nthree'));
    }

    let shown = null;
    const navigator = { setAppBadge: async (n) => { shown = n; }, clearAppBadge: async () => { shown = 0; } };
    const code = fs.readFileSync(path.join(root, 'assets/inbox-db.js'), 'utf8');
    const inbox = new Function('indexedDB', 'navigator', code + 'return inbox;')(database(), navigator);
    const arrive = async (time) => {
        await inbox.startCounting(time);
        await inbox.add({ title: 't', body: 'b', time });
        await inbox.badge();
    };

    await inbox.add({ title: 't', body: 'from before', time: 10 });
    await arrive(100);
    check('messages from before are not counted', shown === 1);
    await arrive(101);
    check('each new one counts', shown === 2 && await inbox.unread() === 2);
    await inbox.markSeen(200);
    check('opening the app clears the number', shown === 0 && await inbox.unread() === 0);
    await arrive(300);
    check('counting starts again', shown === 1);

    delete navigator.setAppBadge;
    check('a browser without numbers does not fail', await inbox.badge() === undefined);

    process.exit(failed ? 1 : 0);
})();
