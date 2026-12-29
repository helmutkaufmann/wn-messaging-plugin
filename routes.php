<?php

use Mercator\Messaging\Classes\Push;
use Mercator\Messaging\Models\Device;

Route::get('messaging/inbox-db.js', function () {
    return response(file_get_contents(__DIR__ . '/assets/inbox-db.js'), 200, [
        'Content-Type'  => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache',
    ]);
});

Route::get('messaging/version', function () {
    return response()->json(['version' => Push::appVersion()], 200, ['Cache-Control' => 'no-store']);
});

// The messages received on a device; the page holds none itself
Route::get('messaging/inbox', function () {
    return response()->view('mercator.messaging::pair', ['token' => null, 'valid' => false, 'publicKey' => null], 200,
        ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
});

// Scope of the service worker is /messaging/, so it does not get in the way of others
Route::get('messaging/push-sw.js', function () {
    return response(file_get_contents(__DIR__ . '/assets/push-sw.js'), 200, [
        'Content-Type'  => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache',
    ]);
});

// A device confirms a notification. Its endpoint is known only to it and this site
Route::post('messaging/push/received', function () {
    $endpoint = request()->input('endpoint');

    if (is_string($endpoint) && $endpoint !== '') {
        Device::where('endpoint_hash', Device::hashEndpoint($endpoint))
            ->update(['received_at' => now(), 'waiting_since' => null]);
    }

    // The same answer for known and unknown endpoints
    return response()->noContent();
})->middleware('throttle:120,1');

// A browser replaced the subscription of a registered device
Route::post('messaging/push/renew', function () {
    $validator = Validator::make(request()->all(), [
        'old'         => 'required|string|max:2000',
        'endpoint'    => 'required|url|starts_with:https://|max:2000',
        'keys.p256dh' => 'required|string|max:255',
        'keys.auth'   => 'required|string|max:255',
    ]);

    if ($validator->fails()) {
        return response()->json(['ok' => false], 422);
    }

    $done = Push::renew($validator->validated());

    return response()->json(['ok' => $done], $done ? 200 : 410);
})->middleware('throttle:30,1');

Route::group(['prefix' => 'messaging/push', 'middleware' => ['throttle:30,1']], function () {
    Route::get('{token}', function (string $token) {
        $valid = Push::isValid($token);

        return response()->view('mercator.messaging::pair', [
            'token'     => $token,
            'valid'     => $valid,
            'publicKey' => $valid ? Push::keys()['publicKey'] : null,
        ], 200, ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex']);
    })->where('token', '[A-Za-z0-9]{40}');

    Route::get('{token}/manifest.json', function (string $token) {
        $name = (parse_url(url('/'), PHP_URL_HOST) ?: 'Site') . ' messages';

        return response()->json([
            'name'       => $name,
            'short_name' => 'Messages',
            'start_url'  => url('messaging/push/' . $token),
            'scope'      => url('messaging') . '/',
            'display'    => 'standalone',
            'icons'      => array_map(fn ($size) => [
                'src'   => url("plugins/mercator/messaging/assets/images/app-$size.png"),
                'sizes' => "{$size}x{$size}",
                'type'  => 'image/png',
            ], [192, 512]),
        ], 200, ['Content-Type' => 'application/manifest+json']);
    })->where('token', '[A-Za-z0-9]{40}');

    Route::post('{token}', function (string $token) {
        $validator = Validator::make(request()->all(), [
            'name'        => 'required|string|max:100',
            'endpoint'    => 'required|url|starts_with:https://|max:2000',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth'   => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false], 422);
        }

        $data = $validator->validated();

        if (!$link = Push::redeem($token)) {
            return response()->json(['ok' => false], 410);
        }

        Device::updateOrCreate(['endpoint_hash' => Device::hashEndpoint($data['endpoint'])], [
            'name'       => $data['name'],
            'endpoint'   => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'server_key' => Push::keys()['publicKey'],
            'comment'    => $link['comment'],
            // Added anew: nothing is outstanding
            'waiting_since' => null,
        ]);

        return response()->json(['ok' => true]);
    })->where('token', '[A-Za-z0-9]{40}');
});
