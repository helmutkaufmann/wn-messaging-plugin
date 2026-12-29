<?php

// Used where the backend settings are empty. "?:" so that empty lines in .env change nothing
return [
    // Channel used when none is named: telegram, ntfy or webpush
    'default' => env('MESSAGING_CHANNEL') ?: 'telegram',

    'telegram' => [
        // TELEGRAM_BOT and TELEGRAM_CHAT are shared with other plugins
        'token' => env('MESSAGING_TELEGRAM_BOT') ?: env('TELEGRAM_BOT', env('TELEGRAM_BOT_TOKEN')),
        'chat'  => env('MESSAGING_TELEGRAM_CHAT') ?: env('TELEGRAM_CHAT'),
    ],
    'ntfy' => [
        'server' => env('MESSAGING_NTFY_SERVER') ?: 'https://ntfy.sh',
        'topic'  => env('MESSAGING_NTFY_TOPIC'),
        'token'  => env('MESSAGING_NTFY_TOKEN'),
    ],
    'webpush' => [
        // Made and saved in the settings, if empty
        'public_key'  => env('MESSAGING_WEBPUSH_PUBLIC_KEY'),
        'private_key' => env('MESSAGING_WEBPUSH_PRIVATE_KEY'),
        'subject'     => env('MESSAGING_WEBPUSH_SUBJECT'),
        'app_name'    => env('MESSAGING_WEBPUSH_APP_NAME'),
    ],
];
