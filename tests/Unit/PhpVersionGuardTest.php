<?php

namespace Tests\Unit;

use App\Support\PhpVersionGuard;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PhpVersionGuardTest extends TestCase
{
    public function test_accepts_php8427_and_later(): void
    {
        $this->assertTrue(PhpVersionGuard::isSupported('8.4.27'));
        $this->assertTrue(PhpVersionGuard::isSupported('8.4.28'));
        $this->assertTrue(PhpVersionGuard::isSupported('8.5.0'));
    }

    public function test_rejects_older_php_builds(): void
    {
        $this->assertFalse(PhpVersionGuard::isSupported('8.4.26'));
        $this->assertFalse(PhpVersionGuard::isSupported('8.4.0'));
        $this->assertFalse(PhpVersionGuard::isSupported('8.3.15'));
        $this->assertFalse(PhpVersionGuard::isSupported('8.2.12'));
    }

    public function test_throws_in_production_on_unsupported_version(): void
    {
        $this->expectException(RuntimeException::class);
        PhpVersionGuard::check('8.4.26', 'production');
    }

    public function test_allows_older_version_outside_production_and_supported_in_production(): void
    {
        PhpVersionGuard::check('8.4.26', 'local');
        PhpVersionGuard::check('8.4.28', 'production');
        $this->assertTrue(true);
    }
}
