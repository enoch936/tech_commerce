<?php

$configuredOrigins = env('CORS_ALLOWED_ORIGINS');

if (is_string($configuredOrigins) && trim($configuredOrigins) !== '') {
    $allowedOrigins = array_values(array_filter(array_map('trim', explode(',', $configuredOrigins))));
} else {
    $appUrl = (string) env('APP_URL', 'http://localhost:8000');
    $parsed = parse_url($appUrl);
    $origin = isset($parsed['scheme'], $parsed['host'])
        ? $parsed['scheme'].'://'.$parsed['host'].(isset($parsed['port']) ? ':'.$parsed['port'] : '')
        : 'http://localhost:8000';
    $allowedOrigins = [$origin];
}

// Never allow wildcard origin when credentials are supported.
$allowedOrigins = array_values(array_filter($allowedOrigins, static fn (string $o): bool => $o !== '*' && $o !== ''));

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PATCH', 'PUT', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'X-CSRF-TOKEN',
        'X-Requested-With',
        'X-Cart-Token',
        'X-Order-Token',
        'Idempotency-Key',
        'X-Idempotency-Key',
    ],

    'exposed_headers' => ['X-Cart-Token'],

    'max_age' => 600,

    'supports_credentials' => true,
];
