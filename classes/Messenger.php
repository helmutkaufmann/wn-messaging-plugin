<?php

namespace Mercator\Messaging\Classes;

use Cache;
use Illuminate\Support\Facades\Http;
use Log;
use Mercator\Messaging\Classes\Channels\NtfyChannel;
use Mercator\Messaging\Classes\Channels\TelegramChannel;
use Mercator\Messaging\Classes\Channels\WebPushChannel;
use Mercator\Messaging\Models\Log as MessageLog;
use Mercator\Messaging\Models\Settings;

/**
 * Sends messages through a channel and records the result.
 */
class Messenger
{
    public const CHANNELS = [
        'telegram' => TelegramChannel::class,
        'ntfy'     => NtfyChannel::class,
        'webpush'  => WebPushChannel::class,
    ];

    /**
     * Sends after the response has been delivered, so visitors do not wait.
     */
    public static function queue($text, array $options = []): void
    {
        app()->terminating(fn () => static::send($text, $options));
    }

    /**
     * Sends now. Options: channel, to, token, and whatever the channel accepts.
     * Without a channel the default one is used.
     */
    public static function send($text, array $options = []): bool
    {
        $name = ($options['channel'] ?? null) ?: static::defaultChannel();
        $recipient = null;
        $error = null;

        try {
            if (trim((string) $text) === '') {
                throw new \InvalidArgumentException('The message is empty.');
            }
            if (!isset(static::CHANNELS[$name])) {
                throw new \InvalidArgumentException("Unknown channel \"$name\".");
            }
            $channel = new (static::CHANNELS[$name])();
            $recipient = $channel->recipient($options);
            $channel->send((string) $text, $recipient, $options);
        } catch (\Throwable $e) {
            $error = static::scrub($e->getMessage());
            Log::warning("Messaging ($name): $error");
        }

        static::record($name, $recipient, (string) $text, $error);

        return $error === null;
    }

    /** The backend setting, else MESSAGING_CHANNEL from .env, else Telegram. */
    public static function defaultChannel(): string
    {
        try {
            $value = Settings::get('default_channel');
        } catch (\Throwable $e) {
            $value = null;
        }

        return $value ?: (config('mercator.messaging::default') ?: 'telegram');
    }

    /**
     * @return array chat ID => title, for chats that wrote to the bot recently
     */
    public static function telegramChats($token = null): array
    {
        try {
            return (new TelegramChannel())->chats($token);
        } catch (\Throwable $e) {
            Log::warning('Messaging (telegram): ' . static::scrub($e->getMessage()));
            return [];
        }
    }

    /**
     * A backend setting wins; the config (.env) is used where it is empty.
     */
    public static function setting(string $channel, string $key): ?string
    {
        try {
            $value = Settings::get($channel . '_' . $key);
        } catch (\Throwable $e) {
            $value = null;
        }

        $value = trim((string) $value) ?: trim((string) config("mercator.messaging::$channel.$key"));

        return $value === '' ? null : $value;
    }

    /** Removes bot tokens, which are part of Telegram URLs, from error texts. */
    protected static function scrub(string $message): string
    {
        return preg_replace('/\d{6,}:[\w-]{30,}/', '<token>', $message);
    }

    protected static function record(string $channel, ?string $recipient, string $text, ?string $error): void
    {
        try {
            MessageLog::create([
                'channel'   => $channel,
                'recipient' => $recipient,
                'message'   => mb_substr($text, 0, 4000),
                'success'   => $error === null,
                'error'     => $error,
            ]);

            // There is no cron, so old entries are removed now and then on writing
            if (random_int(1, 20) === 1) {
                MessageLog::prune();
            }
        } catch (\Throwable $e) {
            Log::warning('Messaging: could not write the log: ' . $e->getMessage());
        }
    }
}
