<?php

namespace Mercator\Messaging\Classes;

use Cache;
use Mercator\Messaging\Models\Settings;
use Minishlink\WebPush\VAPID;
use Str;

/**
 * Keys and device pairing for Web Push.
 */
class Push
{
    public const PAIRING_MINUTES = 60;

    /**
     * The VAPID keys of this site. A pair is made and saved on first use.
     * Changing it later means that every device has to be added again.
     */
    public static function keys(): array
    {
        $public = Messenger::setting('webpush', 'public_key');
        $private = Messenger::setting('webpush', 'private_key');

        // Keys made here are kept outside the settings form, so saving an
        // empty form cannot remove them
        if (!$public || !$private) {
            $public = Settings::get('webpush_generated_public_key');
            $private = Settings::get('webpush_generated_private_key');
        }

        if (!$public || !$private) {
            ['publicKey' => $public, 'privateKey' => $private] = VAPID::createVapidKeys();
            Settings::set(['webpush_generated_public_key' => $public, 'webpush_generated_private_key' => $private]);
        }

        // Push services want a contact: a mailto: or https: address
        $subject = Messenger::setting('webpush', 'subject') ?: url('/');
        if (!preg_match('#^(mailto:|https://)#', $subject)) {
            $subject = 'mailto:webmaster@' . (parse_url($subject, PHP_URL_HOST) ?: 'localhost');
        }

        return ['publicKey' => $public, 'privateKey' => $private, 'subject' => $subject];
    }

    /** A link that adds one device, once, within the next hour. */
    public static function pairingUrl(): string
    {
        static::keys();

        $token = Str::random(40);
        Cache::put(static::cacheKey($token), true, now()->addMinutes(static::PAIRING_MINUTES));

        return url('messaging/push/' . $token);
    }

    public static function isValid(string $token): bool
    {
        return Cache::has(static::cacheKey($token));
    }

    /** Uses the link up. */
    public static function redeem(string $token): bool
    {
        return (bool) Cache::pull(static::cacheKey($token));
    }

    protected static function cacheKey(string $token): string
    {
        return 'messaging-pair-' . hash('sha256', $token);
    }
}
