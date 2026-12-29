<?php

namespace Mercator\Messaging\Classes\Channels;

interface Channel
{
    /** Who the message goes to: the given recipient, or the configured default. */
    public function recipient(array $options): string;

    /** @throws \RuntimeException if the message was not accepted */
    public function send(string $text, string $recipient, array $options = []): void;
}
