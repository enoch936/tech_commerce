<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function testProductListDetailAndCategoriesExposeCatalogData(): void
    {
        $category = $this->category(['name' => 'Laptops', 'slug' => 'laptops']);
        $product = $this->product([
            'category_id' => $category->id,
            'name' => 'Aero Fourteen',
            'slug' => 'aero-fourteen',
            'price' => '849.00',
            'is_active' => true,
            'published_at' => now(),
        ]);

        $this->assertNotNull($product->id);

        $this->getJson('/api/catalog/products')
            ->assertOk()
            ->assertSee('Aero Fourteen', false);

        $this->getJson('/api/catalog/categories')
            ->assertOk()
            ->assertSee('Laptops', false);

        $this->getJson('/api/catalog/products/aero-fourteen')
            ->assertOk()
            ->assertSee('Aero Fourteen', false);
    }

    public function testMissingProductReturnsNotFound(): void
    {
        $this->getJson('/api/catalog/products/does-not-exist')->assertNotFound();
    }
}
