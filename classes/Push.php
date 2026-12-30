<?php

namespace Mercator\Messaging\Classes;

use Cache;
use Mercator\Messaging\Models\Device;
use Mercator\Messaging\Models\Settings;
use Minishlink\WebPush\VAPID;
use Str;

/**
 * Keys and device pairing for Web Push.
 */
class Push
{
    public const PAIRING_MINUTES = 60;

    public const MAX_DEVICES = 10;

    /**
     * The VAPID keys of this site. Empty keys are made anew. Devices added
     * under another public key can no longer be reached and are removed.
     */
    public static function keys(): array
    {
        $public = Messenger::setting('webpush', 'public_key');
        $private = Messenger::setting('webpush', 'private_key');

        if (!$public || !$private) {
            ['publicKey' => $public, 'privateKey' => $private] = VAPID::createVapidKeys();
            Settings::set(['webpush_public_key' => $public, 'webpush_private_key' => $private]);
        }

        Device::whereNotNull('server_key')->where('server_key', '!=', $public)->delete();

        $subject = static::subject(Messenger::setting('webpush', 'subject'), url('/'));

        return ['publicKey' => $public, 'privateKey' => $private, 'subject' => $subject];
    }

    /**
     * Push services want a contact: a mailto: or https: address. Without one
     * the site's address serves. Apple refuses (403) names that are not public,
     * so a local site gets a placeholder.
     */
    public static function subject(?string $contact, string $site): string
    {
        $host = (string) parse_url($site, PHP_URL_HOST);
        $public = str_contains($host, '.')
            && !filter_var($host, FILTER_VALIDATE_IP)
            && !preg_match('/\.(test|local|localhost|invalid|internal)$/i', $host);

        $subject = $contact ?: ($public ? $site : 'mailto:webmaster@example.com');

        return preg_match('#^(mailto:|https://)#', $subject)
            ? $subject
            : 'mailto:webmaster@' . ($public ? $host : 'example.com');
    }

    /**
     * A link that adds devices within the next hour: one, unless more are asked
     * for. The comment is saved with every device added through it.
     */
    public static function pairingUrl(int $uses = 1, ?string $comment = null): string
    {
        static::keys();

        $token = Str::random(40);
        $expires = now()->addMinutes(static::PAIRING_MINUTES);

        Cache::put(static::cacheKey($token), [
            'uses'    => max(1, min(static::MAX_DEVICES, $uses)),
            'comment' => mb_substr(trim((string) $comment), 0, 255) ?: null,
            'expires' => $expires->getTimestamp(),
        ], $expires);

        return url('messaging/push/' . $token);
    }

    public static function isValid(string $token): bool
    {
        return Cache::has(static::cacheKey($token));
    }

    /**
     * Takes one registration from the link. Returns what the link carries,
     * or null if it is used up or too old.
     */
    public static function redeem(string $token): ?array
    {
        $key = static::cacheKey($token);

        // Locked, so two devices at once cannot both take the last one
        return Cache::lock($key . '-lock', 10)->block(5, function () use ($key) {
            if (!$link = Cache::get($key)) {
                return null;
            }

            if (--$link['uses'] > 0) {
                Cache::put($key, $link, \Carbon\Carbon::createFromTimestamp($link['expires']));
            } else {
                Cache::forget($key);
            }

            return $link;
        });
    }

    public const GONE_DAYS = 30;

    /**
     * Removes a device whose subscription the push service reports as ended.
     * Who it was is kept for a while, in case the browser only replaced it.
     */
    public static function expire(string $hash): void
    {
        if ($device = Device::where('endpoint_hash', $hash)->first()) {
            Cache::put(static::goneKey($hash), $device->only(['name', 'comment', 'server_key']), now()->addDays(static::GONE_DAYS));
            $device->delete();
        }
    }

    /**
     * Moves a device to its new subscription. Only for a device that is known by
     * its old address, or ended recently; one removed by hand stays removed.
     */
    public static function renew(array $data): bool
    {
        $old = $data['old'];

        // A browser stays with its push service
        if (parse_url($old, PHP_URL_HOST) !== parse_url($data['endpoint'], PHP_URL_HOST)) {
            return false;
        }

        $public = static::keys()['publicKey'];
        $hash = Device::hashEndpoint($old);
        $device = Device::where('endpoint_hash', $hash)->first();

        if (!$device) {
            $gone = Cache::get(static::goneKey($hash));

            if (!$gone || $gone['server_key'] !== $public) {
                return false;
            }

            $device = new Device($gone);
        }

        $new = Device::hashEndpoint($data['endpoint']);
        Device::where('endpoint_hash', $new)->where('id', '!=', (int) $device->id)->delete();

        $device->fill([
            'endpoint'      => $data['endpoint'],
            'endpoint_hash' => $new,
            'public_key'    => $data['keys']['p256dh'],
            'auth_token'    => $data['keys']['auth'],
            'server_key'    => $public,
            'waiting_since' => null,
        ])->save();

        Cache::forget(static::goneKey($hash));

        return true;
    }

    /** What the installed app is called; several sites are then told apart on a Home Screen */
    public static function appName(): string
    {
        $name = Messenger::setting('webpush', 'app_name')
            ?: static::nameFromHost((string) parse_url(url('/'), PHP_URL_HOST));

        return mb_substr($name ?: 'Messages', 0, 30);
    }

    /** "Mercator" for mercator.li and www.mercator.li; nothing for localhost or an IP address */
    public static function nameFromHost(string $host): string
    {
        $labels = explode('.', rtrim($host, '.'));

        if (count($labels) < 2 || filter_var($host, FILTER_VALIDATE_IP) || str_starts_with($host, '[')) {
            return '';
        }

        array_pop($labels);
        $name = array_pop($labels);

        // As in example.co.uk, where the ending has two parts
        if ($labels && in_array($name, ['co', 'com', 'org', 'net', 'ac', 'gov'], true)) {
            $name = array_pop($labels);
        }

        // Domains with umlauts may arrive in their ASCII form
        if (str_starts_with($name, 'xn--') && function_exists('idn_to_utf8')) {
            $name = idn_to_utf8($name) ?: $name;
        }

        return mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
    }

    /** Changes whenever the app's page or scripts do, so that open apps notice. */
    public static function appVersion(): string
    {
        $files = ['views/pair.php', 'assets/inbox-db.js', 'assets/push-sw.js'];

        return substr(md5(static::appName() . implode('', array_map(fn ($file) => md5_file(dirname(__DIR__) . '/' . $file), $files))), 0, 12);
    }

    protected static function goneKey(string $hash): string
    {
        return 'messaging-gone-' . $hash;
    }

    protected static function cacheKey(string $token): string
    {
        return 'messaging-pair-' . hash('sha256', $token);
    }
}
