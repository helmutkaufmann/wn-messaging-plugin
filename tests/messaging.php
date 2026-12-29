<?php
// Run from the project root: php plugins/mercator/messaging/tests/messaging.php
// HTTP is faked and database writes are rolled back.
require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Http;
use Mercator\Messaging\Classes\Messenger;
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
    Settings::set('default_channel', 'telegram');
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
} finally {
    DB::rollBack();
    Settings::clearInternalCache();
    Cache::forget('system::settings.mercator_messaging_settings');
}
exit($failed ? 1 : 0);
