<?php

namespace Mercator\Messaging\Classes\Channels;

use Illuminate\Support\Facades\Http;
use Mercator\Messaging\Classes\Messenger;
use Mercator\Messaging\Classes\Text;
use RuntimeException;

/**
 * ntfy.sh or a self-hosted ntfy server.
 */
class NtfyChannel implements Channel
{
    public function recipient(array $options): string
    {
        $topic = ($options['to'] ?? null) ?: Messenger::setting('ntfy', 'topic');

        if (!$topic) {
            throw new RuntimeException('No ntfy topic given or configured.');
        }

        return (string) $topic;
    }

    public function send(string $text, string $recipient, array $options = []): void
    {
        $request = Http::timeout(10);

        if ($token = Messenger::setting('ntfy', 'token')) {
            $request = $request->withToken($token);
        }

        $server = rtrim(Messenger::setting('ntfy', 'server') ?: 'https://ntfy.sh', '/');

        // ntfy turns more than 4096 bytes into an attachment, so long texts are split
        Text::sendParts(Text::split($text, 4096, 'strlen'), function (string $part) use ($request, $server, $recipient, $options) {
            // Publishing as JSON keeps non-ASCII titles intact
            $response = $request->post($server, array_filter([
                'topic'   => $recipient,
                'message' => $part,
                'title'   => $options['title'] ?? null,
                'click'   => $options['url'] ?? null,
            ]));

            if (!$response->successful()) {
                throw new RuntimeException('ntfy: ' . ($response->json('error') ?: 'HTTP ' . $response->status()));
            }
        });
    }
}
