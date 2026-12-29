<?php

// Used where the backend settings are empty
return [
    // Channel used when none is named: telegram, ntfy or webpush
    'default' => env('MESSAGING_CHANNEL', 'telegram'),

    'telegram' => [
        'token' => env('TELEGRAM_BOT', env('TELEGRAM_BOT_TOKEN')),
        'chat'  => env('TELEGRAM_CHAT'),
    ],
    'webpush' => [
        // Made and saved in the settings when the first device is added, if empty
        'public_key'  => env('WEBPUSH_PUBLIC_KEY'),
        'private_key' => env('WEBPUSH_PRIVATE_KEY'),
        'subject'     => env('WEBPUSH_SUBJECT'),
    ],
    'ntfy' => [
        'server' => env('NTFY_SERVER', 'https://ntfy.sh'),
        'topic'  => env('NTFY_TOPIC'),
        'token'  => env('NTFY_TOKEN'),
    ],
];
