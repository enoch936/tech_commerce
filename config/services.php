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
    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
        'folder' => env('CLOUDINARY_FOLDER', 'tech_commerce'),
        'secure' => env('CLOUDINARY_SECURE', true),
    ],

    'payments' => [
        'default' => env('PAYMENT_DEFAULT_GATEWAY', 'sandbox'),
        'sandbox_ui' => env('PAYMENT_SANDBOX_UI'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
        'gateways' => [
            'chapa' => [
                'base_url' => env('CHAPA_BASE_URL', 'https://api.chapa.co'),
                'secret' => env('CHAPA_SECRET_KEY'),
                'public_key' => env('CHAPA_PUBLIC_KEY'),
                'webhook_secret' => env('CHAPA_WEBHOOK_SECRET'),
            ],
            'telebirr' => [
                'enabled' => (bool) env('TELEBIRR_ENABLED', false),
                'base_url' => env('TELEBIRR_BASE_URL'),
                'fabric_app_id' => env('TELEBIRR_FABRIC_APP_ID'),
                'app_secret' => env('TELEBIRR_APP_SECRET'),
                'merchant_app_id' => env('TELEBIRR_MERCHANT_APP_ID'),
                'short_code' => env('TELEBIRR_SHORT_CODE'),
                'private_key' => env('TELEBIRR_PRIVATE_KEY'),
                'public_key' => env('TELEBIRR_PUBLIC_KEY'),
                'webhook_secret' => env('TELEBIRR_WEBHOOK_SECRET'),
            ],
            'cbebirr' => [
                'enabled' => (bool) env('CBE_BIRR_ENABLED', false),
                'secret' => env('CBE_BIRR_SECRET'),
                'webhook_secret' => env('CBE_BIRR_WEBHOOK_SECRET'),
            ],
            'card' => [
                'secret' => env('STRIPE_SECRET_KEY', env('CARD_GATEWAY_SECRET')),
                'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', env('CARD_WEBHOOK_SECRET')),
            ],
            'sandbox' => [
                'secret' => env('SANDBOX_PAYMENT_SECRET'),
                'webhook_secret' => env('SANDBOX_WEBHOOK_SECRET'),
            ],
        ],
    ],
];
