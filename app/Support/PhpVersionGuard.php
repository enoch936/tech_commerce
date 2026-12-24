<?php

namespace App\Support;

use RuntimeException;

final class PhpVersionGuard
{
    public const MINIMUM_VERSION = '8.4.27';

    public static function isSupported(string $version): bool
    {
        return version_compare($version, self::MINIMUM_VERSION, '>=');
    }

    public static function isProduction(?string $environment = null): bool
    {
        if ($environment === null) {
            $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? getenv('APP_ENV');
            $environment = is_string($env) ? $env : '';
        }

        return strtolower(trim($environment)) === 'production';
    }

    public static function check(string $version, string $environment): void
    {
        if (self::isProduction($environment) && ! self::isSupported($version)) {
            throw new RuntimeException(sprintf(
                'Unsupported PHP runtime: %s or later is required in production (detected %s).',
                self::MINIMUM_VERSION,
                $version,
            ));
        }
    }

    public static function enforceFromGlobals(): void
    {
        if (! self::isProduction() || self::isSupported(PHP_VERSION)) {
            return;
        }

        error_log(sprintf(
            'Easy Tech refused to boot: PHP %s or later is required in production (detected %s).',
            self::MINIMUM_VERSION,
            PHP_VERSION,
        ));

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'Unsupported PHP runtime version.'.PHP_EOL);
        } else {
            if (! headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/plain; charset=utf-8');
            }
            echo 'Service unavailable.';
        }

        exit(1);
    }
}
