<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function testHomePageRenders(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Easy Tech', false);
    }

    public function testCatalogHomeEndpointResponds(): void
    {
        $this->getJson('/api/catalog/home')
            ->assertOk()
            ->assertJsonIsObject();
    }
}
