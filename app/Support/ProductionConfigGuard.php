<?php

namespace App\Support;

use RuntimeException;

final class ProductionConfigGuard
{
    public static function check(string $environment, bool $debug, ?string $appKey): void
    {
        if (strtolower(trim($environment)) !== 'production') {
            return;
        }

        if ($debug) {
            throw new RuntimeException('Unsafe production configuration: APP_DEBUG must be false in production.');
        }

        if (! is_string($appKey) || trim($appKey) === '') {
            throw new RuntimeException('Unsafe production configuration: APP_KEY must be set in production.');
        }
    }
}
