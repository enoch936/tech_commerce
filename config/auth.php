<?php

use App\Models\User;

return [
    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => null,
        ],
    ],
    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],
    ],
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],
    'password_timeout' => (int) env('AUTH_PASSWORD_TIMEOUT', 900),
    'require_admin_2fa' => (bool) env('AUTH_REQUIRE_ADMIN_2FA', strtolower((string) env('APP_ENV', 'production')) === 'production'),
    'check_breached_passwords' => (bool) env('AUTH_CHECK_BREACHED_PASSWORDS', false),
    'lockout_max_attempts' => (int) env('AUTH_LOCKOUT_MAX_ATTEMPTS', 5),
    'lockout_account_max_attempts' => (int) env('AUTH_LOCKOUT_ACCOUNT_MAX_ATTEMPTS', 10),
    'lockout_decay_seconds' => (int) env('AUTH_LOCKOUT_DECAY_SECONDS', 900),
];
