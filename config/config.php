<?php

// Used where the backend settings are empty
return [
    // Channel used when none is named: telegram or ntfy
    'default' => env('MESSAGING_CHANNEL', 'telegram'),

    'telegram' => [
        'token' => env('TELEGRAM_BOT', env('TELEGRAM_BOT_TOKEN')),
        'chat'  => env('TELEGRAM_CHAT'),
    ],
    'ntfy' => [
        'server' => env('NTFY_SERVER', 'https://ntfy.sh'),
        'topic'  => env('NTFY_TOPIC'),
        'token'  => env('NTFY_TOKEN'),
    ],
];
