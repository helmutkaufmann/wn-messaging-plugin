<?php

namespace Mercator\Messaging\Classes\Channels;

use Mercator\Messaging\Classes\Push;
use Mercator\Messaging\Models\Device;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use RuntimeException;

/**
 * Notifications from this site to paired browsers, without an app of a third party.
 */
class WebPushChannel implements Channel
{
    public const ALL = 'all';

    public function recipient(array $options): string
    {
        return (string) (($options['to'] ?? null) ?: static::ALL);
    }

    public function send(string $text, string $recipient, array $options = []): void
    {
        if (!class_exists(WebPush::class)) {
            throw new RuntimeException('The library minishlink/web-push is not installed (composer require minishlink/web-push:^11.0).');
        }

        $keys = Push::keys();

        $devices = $recipient === static::ALL ? Device::all() : Device::where('name', $recipient)->get();

        if ($devices->isEmpty()) {
            throw new RuntimeException($recipient === static::ALL ? 'No device has been added yet.' : "No device called \"$recipient\".");
        }

        // A client can be bound for tests
        $client = app()->bound('messaging.webpush.client') ? app('messaging.webpush.client') : null;
        $webPush = new WebPush(['VAPID' => $keys], [], $client);

        $payload = json_encode([
            'title' => mb_substr(($options['title'] ?? null) ?: (parse_url(url('/'), PHP_URL_HOST) ?: 'Message'), 0, 100),
            'body'  => mb_substr($text, 0, 700),
            'url'   => $options['url'] ?? url('/'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($devices as $device) {
            $webPush->queueNotification(Subscription::create([
                'endpoint'        => $device->endpoint,
                'keys'            => ['p256dh' => $device->public_key, 'auth' => $device->auth_token],
                'contentEncoding' => 'aes128gcm',
            ]), $payload);
        }

        $delivered = 0;
        $reason = '';

        foreach ($webPush->flush() as $report) {
            $hash = Device::hashEndpoint($report->getEndpoint());

            if ($report->isSuccess()) {
                $delivered++;
                Device::where('endpoint_hash', $hash)->update(['last_used_at' => now()]);
                continue;
            }

            // The endpoint is a secret of the device, so only the status is kept
            $reason = 'HTTP ' . ($report->getResponse()?->getStatusCode() ?: 'no answer');

            if ($report->isSubscriptionExpired()) {
                Device::where('endpoint_hash', $hash)->delete();
                $reason .= ', the subscription has ended and the device was removed';
            }
        }

        if (!$delivered) {
            throw new RuntimeException('Web Push: ' . $reason);
        }
    }
}
