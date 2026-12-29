<?php

namespace Mercator\Messaging\Classes\Channels;

use Mercator\Messaging\Classes\Push;
use Mercator\Messaging\Classes\Text;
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
        $to = $options['to'] ?? [];

        if (!$to || in_array(static::ALL, $to, true)) {
            return static::ALL;
        }

        // Ticked devices arrive as "id:5"; the log shows their names
        return implode(', ', array_map(function ($one) {
            return str_starts_with($one, 'id:') ? (Device::find(substr($one, 3))?->name ?? $one) : $one;
        }, $to));
    }

    /** @return \Illuminate\Support\Collection the devices meant by the list, each once */
    protected function devices(array $to)
    {
        if (!$to || in_array(static::ALL, $to, true)) {
            $all = Device::all();

            if ($all->isEmpty()) {
                throw new RuntimeException('No device has been added yet.');
            }

            return $all;
        }

        $devices = collect();

        foreach ($to as $one) {
            $found = match (true) {
                str_starts_with($one, 'id:')    => Device::where('id', substr($one, 3))->get(),
                str_starts_with($one, 'group:') => Device::where('comment', substr($one, 6))->get(),
                default                         => Device::where('name', $one)->get(),
            };

            // Nothing is sent if one entry is wrong, so that nobody is left out unnoticed
            if ($found->isEmpty()) {
                throw new RuntimeException("No device for \"$one\".");
            }

            $devices = $devices->concat($found);
        }

        return $devices->unique('id');
    }

    public function send(string $text, string $recipient, array $options = []): void
    {
        if (!class_exists(WebPush::class)) {
            throw new RuntimeException('The library minishlink/web-push is not installed (composer require minishlink/web-push:^11.0).');
        }

        $keys = Push::keys();

        $devices = $this->devices($options['to'] ?? []);

        // A client can be bound for tests
        $client = app()->bound('messaging.webpush.client') ? app('messaging.webpush.client') : null;
        $webPush = new WebPush(['VAPID' => $keys], [], $client);

        $title = mb_substr(($options['title'] ?? null) ?: (parse_url(url('/'), PHP_URL_HOST) ?: 'Message'), 0, 100);

        // A long text becomes several numbered notifications, of which a push service takes 700 characters well
        $parts = Text::split($text, 700, 'mb_strlen');
        $payloads = [];

        foreach ($parts as $i => $part) {
            $payloads[] = json_encode([
                'title' => count($parts) > 1 ? sprintf('%s (%d/%d)', $title, $i + 1, count($parts)) : $title,
                'body'  => $part,
                'url'   => $options['url'] ?? null,
                'icon'  => url('plugins/mercator/messaging/assets/images/app-192.png'),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $subscriptions = $devices->map(fn ($device) => Subscription::create([
            'endpoint'        => $device->endpoint,
            'keys'            => ['p256dh' => $device->public_key, 'auth' => $device->auth_token],
            'contentEncoding' => 'aes128gcm',
        ]));

        // Part by part, so that they arrive in order
        $delivered = 0;
        $reason = '';

        foreach ($payloads as $payload) {
            foreach ($subscriptions as $subscription) {
                $webPush->queueNotification($subscription, $payload);
            }

            foreach ($webPush->flush() as $report) {
                $hash = Device::hashEndpoint($report->getEndpoint());

                if ($report->isSuccess()) {
                    $delivered++;
                    Device::where('endpoint_hash', $hash)->update(['last_used_at' => now()]);
                    Device::where('endpoint_hash', $hash)->whereNull('waiting_since')->update(['waiting_since' => now()]);
                    continue;
                }

                // The endpoint is a secret of the device, so only the status is kept
                $reason = 'HTTP ' . ($report->getResponse()?->getStatusCode() ?: 'no answer');

                if ($report->isSubscriptionExpired()) {
                    Device::where('endpoint_hash', $hash)->delete();
                    $reason .= ', the subscription has ended and the device was removed';
                }
            }
        }

        if (!$delivered) {
            throw new RuntimeException('Web Push: ' . $reason);
        }
    }
}
