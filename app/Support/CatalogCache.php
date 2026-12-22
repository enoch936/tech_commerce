<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

final class CatalogCache
{
    private const VERSION_KEY = 'et_catalog_cache_version';

    private const DASHBOARD_VERSION_KEY = 'et_admin_dashboard_version';

    public static function version(): int
    {
        $value = Cache::get(self::VERSION_KEY);

        if (is_numeric($value) && (int) $value >= 1) {
            return (int) $value;
        }

        Cache::forever(self::VERSION_KEY, 1);

        return 1;
    }

    public static function key(string $suffix): string
    {
        return 'et_catalog:v'.self::version().':'.$suffix;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $suffix, Closure $callback, int $ttlSeconds = 900): mixed
    {
        return Cache::remember(self::key($suffix), now()->addSeconds($ttlSeconds), $callback);
    }

    public static function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
        Cache::forget('admin_live_shared_state');
        self::invalidateDashboard();
    }

    public static function dashboardVersion(): int
    {
        $value = Cache::get(self::DASHBOARD_VERSION_KEY);

        if (is_numeric($value) && (int) $value >= 1) {
            return (int) $value;
        }

        Cache::forever(self::DASHBOARD_VERSION_KEY, 1);

        return 1;
    }

    public static function invalidateDashboard(): void
    {
        Cache::forever(self::DASHBOARD_VERSION_KEY, self::dashboardVersion() + 1);
        Cache::forget('admin_live_shared_state');
    }
}
