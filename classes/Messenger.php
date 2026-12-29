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

    /** @var string[] why sending failed, since the caller last emptied it */
    public static $errors = [];

    /**
     * Sends now. Options: channel, to, token, and whatever the channel accepts.
     * Without a channel the default ones are used. "to" is one recipient or a
     * list of them; Web Push also knows "all" and "group:name". With several
     * channels, "to" is keyed by channel: ['telegram' => '-1', 'webpush' => 'iPhone'].
     */
    public static function send($text, array $options = []): bool
    {
        if (($link = trim((string) ($options['url'] ?? ''))) !== '') {
            $options['url'] = static::link($link);
        }

        $channels = static::recipients($options['channel'] ?? null) ?: static::defaultChannels();
        $to = $options['to'] ?? null;
        $perChannel = is_array($to) && $to && !array_is_list($to);

        if (count($channels) > 1) {
            // A recipient means something else for each method, so it must say for which
            if (!$perChannel && $to !== null && $to !== '') {
                $error = 'With several methods, give the recipients per method.';
                Log::warning("Messaging: $error");
                static::record(implode(', ', $channels), null, (string) $text, $error);

                return false;
            }

            $results = array_map(fn ($one) => static::send($text, ['channel' => $one, 'to' => $perChannel ? ($to[$one] ?? null) : null] + $options), $channels);

            return !in_array(false, $results, true);
        }

        $name = $channels[0];

        if ($perChannel) {
            $options['to'] = $to[$name] ?? null;
        }

        $recipient = null;
        $error = null;
        $list = static::recipients($options['to'] ?? null);

        // Telegram and ntfy take one recipient per message
        if ($name !== 'webpush' && count($list) > 1) {
            $results = array_map(fn ($one) => static::send($text, ['to' => $one, 'channel' => $name] + $options), $list);

            return !in_array(false, $results, true);
        }

        $emptyList = is_array($options['to'] ?? null) && !$list;
        $options['to'] = $name === 'webpush' ? $list : ($list[0] ?? null);

        try {
            if (trim((string) $text) === '') {
                throw new \InvalidArgumentException('The message is empty.');
            }
            if (!isset(static::CHANNELS[$name])) {
                throw new \InvalidArgumentException("Unknown channel \"$name\".");
            }
            // A selection that came out empty must not fall back to a default or to everybody
            if ($emptyList) {
                throw new \InvalidArgumentException('No recipient selected.');
            }
            // Never taken as the name of a chat or a public topic
            if ($name !== 'webpush' && $options['to'] === 'all') {
                throw new \InvalidArgumentException("\"$name\" cannot send to all; name the recipients.");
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

    /** A path means a page of this site; an address without http gets https */
    protected static function link(string $link): string
    {
        if (preg_match('~^https?://~i', $link)) {
            return $link;
        }

        return str_starts_with($link, '/') ? url($link) : "https://$link";
    }

    /** @return string[] the recipients as a list without doubles and empty entries */
    protected static function recipients($to): array
    {
        $list = array_map(fn ($one) => trim((string) $one), is_iterable($to) ? [...$to] : [$to]);

        return array_values(array_unique(array_filter($list, 'strlen')));
    }

    /**
     * The backend setting, else MESSAGING_CHANNEL from .env (a comma separated
     * list is accepted), else Telegram.
     *
     * @return string[]
     */
    public static function defaultChannels(): array
    {
        try {
            $value = Settings::get('default_channel');
        } catch (\Throwable $e) {
            $value = null;
        }

        $value = static::recipients($value ?: explode(',', (string) config('mercator.messaging::default')));

        return $value ?: ['telegram'];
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
        if ($error !== null) {
            static::$errors[] = "$channel: $error";
        }

        try {
            MessageLog::create([
                'channel'   => $channel,
                'recipient' => $recipient === null ? null : mb_substr($recipient, 0, 255),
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
