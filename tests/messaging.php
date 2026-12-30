<?php
// Run from the project root: php plugins/mercator/messaging/tests/messaging.php
// HTTP is faked and database writes are rolled back.
require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Http;
use Mercator\Messaging\Classes\Messenger;
use Mercator\Messaging\Classes\Push;
use Mercator\Messaging\Classes\Text;
use Mercator\Messaging\Models\Device;
use Mercator\Messaging\Models\Log as MessageLog;
use Mercator\Messaging\Models\Settings;

$failed = 0;
$check = function (string $name, bool $ok) use (&$failed) {
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
    $failed += $ok ? 0 : 1;
};

$token = '123456:' . str_repeat('a', 35);
config(['mercator.messaging::default' => 'telegram', 'mercator.messaging::telegram.token' => $token,
    'mercator.messaging::telegram.chat' => '-1', 'mercator.messaging::ntfy.topic' => 'envtopic',
    'mercator.messaging::ntfy.server' => 'https://ntfy.sh', 'mercator.messaging::ntfy.token' => null]);

$sent = [];
Http::fake(function ($request) use (&$sent) {
    $sent[] = [$request->url(), $request->data()];
    // The second message to these two fails, the ones before and after go through
    $target = $request->data()['chat_id'] ?? $request->data()['topic'] ?? '';
    if (in_array($target, ['-500', 'half'], true) && count(array_filter($sent, fn ($one) => ($one[1]['chat_id'] ?? $one[1]['topic'] ?? '') === $target)) === 2) {
        return Http::response(['ok' => false, 'description' => 'busy', 'error' => 'busy'], 500);
    }
    if (($request->data()['chat_id'] ?? '') === '-404') {
        return Http::response(['ok' => false, 'description' => 'chat not found'], 400);
    }
    return Http::response(['ok' => true, 'result' => []]);
});

DB::beginTransaction();
try {
    Settings::instance()->resetDefault();

    $check('default channel from .env', Messenger::send('a') && str_contains(end($sent)[0], 'sendMessage') && end($sent)[1]['chat_id'] === '-1');
    config(['mercator.messaging::default' => 'ntfy']);
    $check('MESSAGING_CHANNEL=ntfy is used', Messenger::send('b') && end($sent)[1]['topic'] === 'envtopic');
    Settings::set('default_channel', ['telegram']);
    $check('backend default wins over .env', Messenger::send('c') && str_contains(end($sent)[0], 'telegram'));
    Settings::set('telegram_chat', '-2');
    $check('backend chat wins over .env', Messenger::send('d') && end($sent)[1]['chat_id'] === '-2');
    $check('explicit recipient wins', Messenger::send('e', ['to' => '-3']) && end($sent)[1]['chat_id'] === '-3');
    $check('rejected message returns false', Messenger::send('f', ['to' => '-404']) === false);
    $check('failure is logged', MessageLog::where('message', 'f')->where('success', false)->where('error', 'like', '%chat not found%')->exists());
    $check('empty message refused', Messenger::send('  ') === false);
    $check('unknown channel refused', Messenger::send('g', ['channel' => 'pigeon']) === false);
    $check('no token in the log', !MessageLog::where('error', 'like', "%$token%")->orWhere('recipient', 'like', "%$token%")->exists());

    $twig = app('twig.environment');
    $before = count($sent);
    $twig->createTemplate("{{ sendMessage('h') }}{{ sendMessage('j', 'ntfy', 't') }}")->render();
    $check('Twig sends nothing before the response', count($sent) === $before);
    app()->terminate();
    $check('Twig sends both afterwards', count($sent) === $before + 2);
    // Web Push, with a made-up device and a fake push service
    $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $ec = openssl_pkey_get_details($key)['ec'];
    $b64 = fn ($raw) => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    $pushed = [];
    $status = 201;
    app()->instance('messaging.webpush.client', new class($pushed, $status) implements Psr\Http\Client\ClientInterface {
        public function __construct(public array &$pushed, public int &$status) {}
        public function sendRequest(Psr\Http\Message\RequestInterface $request): Psr\Http\Message\ResponseInterface
        {
            $this->pushed[] = $request;
            return new GuzzleHttp\Psr7\Response($this->status);
        }
    });
    Device::query()->delete();
    $check('no device: not sent', Messenger::send('k', ['channel' => 'webpush']) === false);
    $endpoint = 'https://push.example.com/send/abc';
    Device::create(['name' => 'Phone', 'endpoint' => $endpoint, 'endpoint_hash' => Device::hashEndpoint($endpoint),
        'public_key' => $b64("\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT)),
        'auth_token' => $b64(random_bytes(16))]);
    $check('push is sent', Messenger::send('secret text', ['channel' => 'webpush']) && count($pushed) === 1);
    $check('push is signed and encrypted', $pushed && str_starts_with($pushed[0]->getHeaderLine('Authorization'), 'vapid ')
        && $pushed[0]->getHeaderLine('Content-Encoding') === 'aes128gcm' && !str_contains((string) $pushed[0]->getBody(), 'secret text'));
    $check('unknown device name: not sent', Messenger::send('l', ['channel' => 'webpush', 'to' => 'Nobody']) === false);
    $status = 410;
    $check('ended subscription: not sent, device removed', Messenger::send('m', ['channel' => 'webpush']) === false && Device::count() === 0);

    config(['mercator.messaging::webpush.public_key' => null, 'mercator.messaging::webpush.private_key' => null]);
    $first = Push::keys()['publicKey'];
    $add = fn ($key) => Device::create(['name' => 'Old', 'endpoint' => 'https://push.example.com/o', 'endpoint_hash' => Device::hashEndpoint('o'),
        'public_key' => 'a', 'auth_token' => 'b', 'server_key' => $key]);
    Device::query()->delete();
    $add($first);
    Settings::set('log_days', 30);
    $check('saving unchanged keys keeps devices', Device::count() === 1);
    Settings::set(['webpush_public_key' => '', 'webpush_private_key' => '']);
    $second = Settings::get('webpush_public_key');
    $check('emptied keys are made anew on saving', $second && $second !== $first);
    $check('a new key removes the devices', Device::count() === 0);
    Device::query()->delete();
    $add($second);
    Settings::set(['webpush_public_key' => 'other-key', 'webpush_private_key' => 'other']);
    $check('a changed key removes the devices', Device::count() === 0);
    Settings::set(['webpush_public_key' => '', 'webpush_private_key' => '']);

    $before = count($sent);
    $check('a list sends to each once', Messenger::send('s', ['channel' => 'telegram', 'to' => ['-5', '-6', '-5']]) && count($sent) === $before + 2);
    $check('an empty selection sends nothing', !Messenger::send('t', ['channel' => 'telegram', 'to' => []]) && !Messenger::send('u', ['channel' => 'webpush', 'to' => ['']]) && count($sent) === $before + 2);
    $check('all is refused for Telegram and ntfy', !Messenger::send('v', ['channel' => 'telegram', 'to' => 'all']) && !Messenger::send('w', ['channel' => 'ntfy', 'to' => 'all']) && count($sent) === $before + 2);

    $status = 201;
    Device::query()->delete();
    $current = Push::keys()['publicKey'];
    $p256 = $b64("\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT));
    foreach (['A' => 'office', 'B' => 'office', 'C' => 'home'] as $device => $group) {
        Device::create(['name' => $device, 'comment' => $group, 'endpoint' => "https://push.example.com/$device",
            'endpoint_hash' => Device::hashEndpoint("https://push.example.com/$device"), 'public_key' => $p256,
            'auth_token' => $b64(random_bytes(16)), 'server_key' => $current]);
    }
    $count = function ($to) use (&$pushed) {
        $start = count($pushed);
        $ok = Messenger::send('x', ['channel' => 'webpush', 'to' => $to]);
        return [$ok, count($pushed) - $start];
    };
    $check('one device', $count('C') === [true, 1]);
    $check('a group', $count('group:office') === [true, 2]);
    $check('a selection, each device once', $count(['A', 'group:office', 'C']) === [true, 3]);
    $check('all devices', $count('all') === [true, 3] && $count(null) === [true, 3]);
    $check('ticked devices', $count(['id:' . Device::where('name', 'B')->value('id')]) === [true, 1]);
    $check('a wrong name in a list sends nothing', $count(['A', 'Nobody']) === [false, 0]);

    $words = trim(str_repeat('word ', 2000));
    $parts = Text::split($words, 4096, [Text::class, 'utf16Length']);
    $check('long text splits at spaces, nothing lost', count($parts) === 3 && implode(' ', $parts) === $words && max(array_map('mb_strlen', $parts)) <= 4096);
    $emoji = str_repeat("\u{1F600}", 3000);
    $parts = Text::split($emoji, 4096, [Text::class, 'utf16Length']);
    $check('emoji count twice', count($parts) === 2 && implode('', $parts) === $emoji && Text::utf16Length($parts[0]) <= 4096);
    $parts = Text::split(str_repeat("\u{00e4}", 3000), 4096, 'strlen');
    $check('bytes are respected for ntfy', count($parts) === 2 && strlen($parts[0]) <= 4096 && mb_check_encoding($parts[0], 'UTF-8'));
    $before = count($sent);
    $check('Telegram sends the parts', Messenger::send($words, ['channel' => 'telegram', 'to' => '-5']) && count($sent) === $before + 3);
    $note = 'Message incomplete: only 1 of 3 parts could be sent.';
    foreach (['telegram' => '-500', 'ntfy' => 'half'] as $method => $to) {
        $before = count($sent);
        $long = trim(str_repeat('word ', 2400));
        $ok = Messenger::send($long, ['channel' => $method, 'to' => $to]);
        $last = end($sent)[1];
        $check("$method: a missing part fails the message and the reader is told", !$ok && count($sent) === $before + 3 && ($last['text'] ?? $last['message']) === $note);
        $check("$method: the log says so", MessageLog::where('recipient', $to)->where('success', false)->where('error', 'like', "$note%busy%")->exists());
    }

    $status = 201;
    Device::query()->delete();
    Device::create(['name' => 'L', 'endpoint' => 'https://push.example.com/L', 'endpoint_hash' => Device::hashEndpoint('https://push.example.com/L'), 'public_key' => $p256,
        'auth_token' => $b64(random_bytes(16)), 'server_key' => Push::keys()['publicKey']]);
    $start = count($pushed);
    $check('a long Web Push arrives in parts', Messenger::send(str_repeat('word ', 1600), ['channel' => 'webpush']) && count($pushed) === $start + 3);
    $client = app('messaging.webpush.client');
    $calls = 0;
    app()->instance('messaging.webpush.client', new class($calls) implements Psr\Http\Client\ClientInterface {
        public function __construct(public int &$calls) {}
        public function sendRequest(Psr\Http\Message\RequestInterface $request): Psr\Http\Message\ResponseInterface
        {
            return new GuzzleHttp\Psr7\Response(++$this->calls === 2 ? 500 : 201);
        }
    });
    $ok = Messenger::send(str_repeat('other ', 1300), ['channel' => 'webpush']);
    $check('webpush: a missing part fails the message and the device is told', !$ok && $calls === 4);
    $check('webpush: the log says so', MessageLog::where('success', false)->where('error', 'like', '%only 2 of 3 parts%HTTP 500%')->exists());
    app()->instance('messaging.webpush.client', $client);

    $start = count($pushed);
    $check('2000 characters stay one notification', Messenger::send(str_repeat('word ', 400), ['channel' => 'webpush']) && count($pushed) === $start + 1);

    $start = count($pushed);
    $check('Web Push takes ten parts', Messenger::send(trim(str_repeat('word ', 6400)), ['channel' => 'webpush']) && count($pushed) === $start + 10);
    $check('but not eleven', Messenger::send(trim(str_repeat('word ', 7200)), ['channel' => 'webpush']) === false && count($pushed) === $start + 10);

    $d = Device::first();
    $check('an accepted message is waited for', $d->waiting_since && !$d->isInactive() && !$d->received_at);
    $receipt = function ($endpoint) {
        $request = Illuminate\Http\Request::create(url('messaging/push/received'), 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['endpoint' => $endpoint]));
        app()->instance('request', $request);
        return app(Illuminate\Contracts\Http\Kernel::class)->handle($request)->getStatusCode();
    };
    $unknown = $receipt('https://push.example.com/unknown');
    $check('an unknown receipt changes nothing', $unknown === 204 && !Device::first()->received_at);
    $check('a receipt is recorded', $receipt('https://push.example.com/L') === 204 && Device::first()->received_at && !Device::first()->waiting_since);
    Device::query()->update(['waiting_since' => now()->subDays(31)]);
    $check('unconfirmed for 30 days is inactive', Device::first()->isInactive() && Device::inactive()->count() === 1);
    Device::query()->update(['waiting_since' => now()->subDays(29)]);
    $check('not before', Device::inactive()->count() === 0);
    $check('too long is not sent at all', !Messenger::send(str_repeat('x', 30000), ['channel' => 'telegram', 'to' => '-5']) && count($sent) === $before + 3);

    $before = count($sent);
    $check('two methods, each with its default', Messenger::send('two', ['channel' => ['telegram', 'ntfy']]) && count($sent) === $before + 2);
    $check('recipients per method', Messenger::send('two', ['channel' => ['telegram', 'ntfy'], 'to' => ['telegram' => ['-7', '-8'], 'ntfy' => 'x']]) && count($sent) === $before + 5);
    $check('one recipient for two methods is refused', !Messenger::send('two', ['channel' => ['telegram', 'ntfy'], 'to' => '-7']) && count($sent) === $before + 5);
    Settings::set('default_channel', ['telegram', 'ntfy']);
    $check('several default methods', Messenger::send('two') && count($sent) === $before + 7);
    Settings::set('default_channel', []);
    config(['mercator.messaging::default' => 'ntfy, telegram']);
    $check('several in .env', Messenger::defaultChannels() === ['ntfy', 'telegram']);

    $check('contact: a public site is used', Push::subject(null, 'https://example.org/') === 'https://example.org/');
    $check('contact: a local site gets a placeholder', Push::subject(null, 'https://site.test/') === 'mailto:webmaster@example.com');
    $check('contact: http becomes mailto', Push::subject(null, 'http://example.org/') === 'mailto:webmaster@example.org');
    $check('contact: a given one wins', Push::subject('mailto:a@example.org', 'https://site.test/') === 'mailto:a@example.org');

    $make = fn ($endpoint) => Device::create(['name' => 'R', 'comment' => 'g', 'endpoint' => $endpoint,
        'endpoint_hash' => Device::hashEndpoint($endpoint), 'public_key' => 'a', 'auth_token' => 'b', 'server_key' => Push::keys()['publicKey']]);
    $new = fn ($old, $endpoint) => ['old' => $old, 'endpoint' => $endpoint, 'keys' => ['p256dh' => 'c', 'auth' => 'd']];
    $one = 'https://push.example.com/r1';
    $two = 'https://push.example.com/r2';
    $three = 'https://push.example.com/r3';
    $id = $make($one)->id;
    $check('renewal keeps the device', Push::renew($new($one, $two)) && Device::find($id)->endpoint === $two);
    $check('renewal needs the old address', !Push::renew($new('https://push.example.com/guess', $three)));
    $check('renewal stays with the push service', !Push::renew($new($two, 'https://elsewhere.example.org/x')));
    Push::expire(Device::hashEndpoint($two));
    $check('an ended device can return', Push::renew($new($two, $three)) && Device::where('endpoint', $three)->value('comment') === 'g');
    Device::where('endpoint', $three)->delete();
    $check('a removed device stays removed', !Push::renew($new($three, $one)));
    Messenger::$errors = [];
    Messenger::send('x', ['channel' => 'webpush', 'to' => 'Nobody']);
    $check('the reason of a failure is kept', Messenger::$errors === ['webpush: No device for "Nobody".']);

    $link = Push::pairingUrl();
    $token = basename($link);
    $check('pairing link works once', Push::isValid($token) && Push::redeem($token) && !Push::redeem($token));

    $token = basename(Push::pairingUrl(2, 'Family'));
    $check('a link for two devices adds two, with its comment', Push::redeem($token)['comment'] === 'Family' && Push::redeem($token) && !Push::redeem($token));
    $token = basename(Push::pairingUrl(99));
    $check('at most ten per link', Push::redeem($token)['uses'] === 9);

    $before = count($sent);
    Messenger::send('body', ['channel' => 'telegram', 'to' => '-5', 'title' => 'Head', 'url' => '/contact']);
    $check('Telegram gets title and link in the text', end($sent)[1]['text'] === "Head\nbody\n\n" . url('/contact'));
    Messenger::send('<b>x</b>', ['channel' => 'telegram', 'to' => '-5', 'title' => 'Head', 'parse_mode' => 'HTML']);
    $check('formatted Telegram text is left alone', end($sent)[1]['text'] === '<b>x</b>');
    Messenger::send('body', ['channel' => 'ntfy', 'to' => 'x', 'title' => 'Head', 'url' => 'example.org/a']);
    $check('ntfy gets title and link, https added', end($sent)[1]['title'] === 'Head' && end($sent)[1]['click'] === 'https://example.org/a');
    app('twig.environment')->createTemplate("{{ sendMessage('t', 'ntfy', 'x', 'Twig title', 'https://example.org/b') }}")->render();
    app()->terminate();
    $check('Twig passes title and link', (end($sent)[1]['title'] ?? '') === 'Twig title' && (end($sent)[1]['click'] ?? '') === 'https://example.org/b');

    Settings::set('webpush_app_name', '');
    config(['mercator.messaging::webpush.app_name' => null]);
    $version = Push::appVersion();
    $check('the app is named after the domain', Push::appName() === Push::nameFromHost(parse_url(url('/'), PHP_URL_HOST)) && Push::appName() !== '');
    $check('names from hosts', array_map([Push::class, 'nameFromHost'], ['mercator.li', 'www.obergrund.ch', 'shop.example.co.uk', 'localhost', '127.0.0.1'])
        === ['Mercator', 'Obergrund', 'Example', '', '']);
    Settings::set('webpush_app_name', 'Own name');
    $check('a set name is used and reloads open apps', Push::appName() === 'Own name' && Push::appVersion() !== $version);
    $html = view('mercator.messaging::pair', ['token' => null, 'valid' => false, 'publicKey' => null])->render();
    $check('the page carries the name', str_contains($html, '<title>Own name</title>') && str_contains($html, '<h1>Own name</h1>'));

    $fields = ['a' => ['tab' => 'General'], 'b' => ['tab' => 'Telegram'], 'c' => ['tab' => 'ntfy'],
        'd' => ['tab' => 'Web Push'], 'e' => ['tab' => 'Send'], 'f' => ['tab' => 'Log']];
    $order = fn (array $channels) => implode('', array_keys(Settings::orderTabs($fields, $channels)));
    $check('the preferred tab follows General', $order(['webpush']) === 'adbcef' && $order(['telegram']) === 'abcdef');
    $check('several preferred tabs, in their order', $order(['ntfy', 'webpush']) === 'acdbef' && $order([]) === 'abcdef');

} finally {
    DB::rollBack();
    Settings::clearInternalCache();
    Cache::forget('system::settings.mercator_messaging_settings');
}
exit($failed ? 1 : 0);
