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

    public const MAX_PARTS = 10;

    /** Bytes of one notification; push services take about 4000 */
    public const MAX_BYTES = 3500;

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

        // Without a title none is made up: the notification already names the app
        $title = mb_substr((string) ($options['title'] ?? ''), 0, 100);

        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        $payload = fn (string $heading, string $body, array $extra = []) => json_encode([
            'title' => $heading,
            'body'  => $body,
            'url'   => $options['url'] ?? null,
            'icon'  => url('plugins/mercator/messaging/assets/images/app-192.png'),
        ] + $extra, $flags);

        // Only a text too long for one notification is sent in several. The device joins them again
        // by group and part number, whatever order they arrive in.
        $group = bin2hex(random_bytes(6));
        $room = static::MAX_BYTES - strlen($payload("$title (10/10)", '', ['group' => $group, 'part' => 10, 'total' => 10, 'before' => "\n\n"]));
        $parts = Text::split($text, $room, fn (string $s) => strlen(json_encode($s, $flags)) - 2, static::MAX_PARTS);
        $total = count($parts);

        // What the split took out between two parts, a space or a line break, to put back
        $before = [];
        $end = 0;
        foreach ($parts as $i => $part) {
            $at = strpos($text, $part, $end);
            $before[$i] = substr($text, $end, min($at - $end, 2));
            $end = $at + strlen($part);
        }

        $subscriptions = $devices->map(fn ($device) => Subscription::create([
            'endpoint'        => $device->endpoint,
            'keys'            => ['p256dh' => $device->public_key, 'auth' => $device->auth_token],
            'contentEncoding' => 'aes128gcm',
        ]))->keyBy(fn ($one) => Device::hashEndpoint($one->getEndpoint()));

        // How many parts each device got, and which devices are gone
        $got = [];
        $expired = [];
        $reason = '';

        $deliver = function (string $payload, $to) use ($webPush, &$expired, &$reason) {
            foreach ($to as $subscription) {
                $webPush->queueNotification($subscription, $payload);
            }

            $delivered = [];

            foreach ($webPush->flush() as $report) {
                $hash = Device::hashEndpoint($report->getEndpoint());

                if ($report->isSuccess()) {
                    $delivered[] = $hash;
                    Device::where('endpoint_hash', $hash)->update(['last_used_at' => now()]);
                    Device::where('endpoint_hash', $hash)->whereNull('waiting_since')->update(['waiting_since' => now()]);
                    continue;
                }

                // The endpoint is a secret of the device, so only the status is kept
                $reason = 'HTTP ' . ($report->getResponse()?->getStatusCode() ?: 'no answer');

                if ($report->isSubscriptionExpired()) {
                    Push::expire($hash);
                    $expired[$hash] = true;
                    $reason .= ', the subscription has ended and the device was removed';
                }
            }

            return $delivered;
        };

        // Part by part
        foreach ($parts as $i => $part) {
            $heading = $total > 1 ? trim(sprintf('%s (%d/%d)', $title, $i + 1, $total)) : $title;
            $extra = $total > 1 ? ['group' => $group, 'part' => $i + 1, 'total' => $total, 'before' => $before[$i]] : [];

            foreach ($deliver($payload($heading, $part, $extra), $subscriptions) as $hash) {
                $got[$hash] = ($got[$hash] ?? 0) + 1;
            }
        }

        if (!$got) {
            throw new RuntimeException('Web Push: ' . $reason);
        }

        // Devices that are still there but missed some of the parts are told
        $short = array_filter(array_diff_key($got, $expired), fn ($count) => $count < $total);

        if ($short) {
            foreach ($short as $hash => $count) {
                $deliver($payload($title, Text::incomplete($count, $total)), [$subscriptions[$hash]]);
            }

            $fewest = min($short);
            throw new RuntimeException('Web Push: ' . Text::incomplete($fewest, $total) . " $reason");
        }
    }
}
