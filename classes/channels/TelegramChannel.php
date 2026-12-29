<?php

namespace Mercator\Messaging\Classes\Channels;

use Cache;
use Illuminate\Support\Facades\Http;
use Mercator\Messaging\Classes\Messenger;
use Mercator\Messaging\Classes\Text;
use RuntimeException;

class TelegramChannel implements Channel
{
    public function recipient(array $options): string
    {
        $chat = ($options['to'] ?? null) ?: Messenger::setting('telegram', 'chat');

        if (!$chat) {
            throw new RuntimeException('No chat ID given or configured.');
        }

        return (string) $chat;
    }

    public function send(string $text, string $recipient, array $options = []): void
    {
        $token = $this->token($options['token'] ?? null);

        // A chat title is accepted too and looked up once an hour
        if (!is_numeric($recipient) && !str_starts_with($recipient, '@')) {
            $recipient = (string) Cache::remember('messaging-chat-' . sha1($token . $recipient), 3600, function () use ($token, $recipient) {
                $id = array_search($recipient, $this->chats($token), true);
                if ($id === false) {
                    throw new RuntimeException("No chat called \"$recipient\" was found.");
                }
                return $id;
            });
        }

        $extra = array_intersect_key($options, array_flip([
            'parse_mode', 'protect_content', 'disable_notification', 'link_preview_options',
        ]));

        // Telegram has no heading or link of its own, so they are written into plain text
        if (empty($extra['parse_mode'])) {
            $text = implode("\n\n", array_filter([
                implode("\n", array_filter([$options['title'] ?? null, $text], 'strlen')),
                $options['url'] ?? null,
            ], 'strlen'));
        }

        // Formatted text is not split, as that would tear tags or entities apart
        $parts = empty($extra['parse_mode']) ? Text::split($text, 4096, [Text::class, 'utf16Length']) : [$text];

        foreach ($parts as $part) {
            $this->call($token, 'sendMessage', ['chat_id' => $recipient, 'text' => $part] + $extra);
        }
    }

    public function chats($token = null): array
    {
        $chats = [];

        foreach ($this->call($this->token($token), 'getUpdates') as $update) {
            foreach (['message', 'channel_post', 'my_chat_member'] as $kind) {
                if ($chat = $update[$kind]['chat'] ?? null) {
                    $chats[$chat['id']] = $chat['title'] ?? $chat['username'] ?? $chat['first_name'] ?? '';
                }
            }
        }

        return $chats;
    }

    protected function token($token = null): string
    {
        $token = $token ?: Messenger::setting('telegram', 'token');

        if (!$token) {
            throw new RuntimeException('No Telegram bot token configured.');
        }

        return $token;
    }

    protected function call(string $token, string $method, array $data = []): array
    {
        $response = Http::timeout(10)->post("https://api.telegram.org/bot$token/$method", $data);

        if (!$response->json('ok')) {
            throw new RuntimeException('Telegram: ' . ($response->json('description') ?: 'HTTP ' . $response->status()));
        }

        return (array) $response->json('result');
    }
}
