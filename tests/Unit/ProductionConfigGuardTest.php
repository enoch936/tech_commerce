<?php

namespace Tests\Unit;

use App\Support\ProductionConfigGuard;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ProductionConfigGuardTest extends TestCase
{
    public function test_production_rejects_debug_mode(): void
    {
        $this->expectException(RuntimeException::class);

        ProductionConfigGuard::check('production', true, 'base64:key');
    }

    public function test_production_rejects_a_missing_application_key(): void
    {
        $this->expectException(RuntimeException::class);

        ProductionConfigGuard::check('production', false, '');
    }

    public function test_non_production_environment_allows_local_configuration(): void
    {
        ProductionConfigGuard::check('local', true, null);

        $this->assertTrue(true);
    }
}
