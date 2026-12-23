<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DatabaseCompat
{
    private static ?bool $isTiDB = null;

    public static function isTiDB(): bool
    {
        if (self::$isTiDB !== null) {
            return self::$isTiDB;
        }

        try {
            $version = DB::selectOne('SELECT VERSION() as version');
            $raw = is_object($version) ? (string) ($version->version ?? '') : '';
            self::$isTiDB = stripos($raw, 'tidb') !== false;
        } catch (\Throwable) {
            self::$isTiDB = false;
        }

        return self::$isTiDB;
    }
}
