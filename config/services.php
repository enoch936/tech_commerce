<?php

return [
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'payments' => [
        'default' => env('PAYMENT_DEFAULT_GATEWAY', 'sandbox'),
        'telebirr' => [
            'secret' => env('TELEBIRR_SECRET'),
        ],
        'cbe_birr' => [
            'secret' => env('CBE_BIRR_SECRET'),
        ],
        'card' => [
            'secret' => env('CARD_GATEWAY_SECRET'),
        ],
        'sandbox' => [
            'secret' => env('SANDBOX_PAYMENT_SECRET', 'sandbox-secret'),
        ],
    ],
];