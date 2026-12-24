<?php

namespace Tests\Unit;

use App\Support\PhpVersionGuard;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PhpVersionGuardTest extends TestCase
{
    public function test_accepts_php83_and_later(): void
    {
        $this->assertTrue(PhpVersionGuard::isSupported('8.3.0'));
        $this->assertTrue(PhpVersionGuard::isSupported('8.3.36'));
        $this->assertTrue(PhpVersionGuard::isSupported('8.4.27'));
        $this->assertTrue(PhpVersionGuard::isSupported('8.5.0'));
    }

    public function test_rejects_older_php_builds(): void
    {
        $this->assertFalse(PhpVersionGuard::isSupported('8.2.12'));
        $this->assertFalse(PhpVersionGuard::isSupported('8.2.99'));
        $this->assertFalse(PhpVersionGuard::isSupported('8.1.31'));
    }

    public function test_throws_in_production_on_unsupported_version(): void
    {
        $this->expectException(RuntimeException::class);
        PhpVersionGuard::check('8.2.12', 'production');
    }

    public function test_allows_older_version_outside_production_and_supported_in_production(): void
    {
        PhpVersionGuard::check('8.2.12', 'local');
        PhpVersionGuard::check('8.3.36', 'production');
        $this->assertTrue(true);
    }
}
