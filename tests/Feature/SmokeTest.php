<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Easy Tech', false);
    }

    public function test_catalog_home_endpoint_responds(): void
    {
        $this->getJson('/api/catalog/home')
            ->assertOk()
            ->assertJsonIsObject();
    }
}
