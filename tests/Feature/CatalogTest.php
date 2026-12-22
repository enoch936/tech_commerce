<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_product_list_detail_and_categories_expose_catalog_data(): void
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

    public function test_missing_product_returns_not_found(): void
    {
        $this->getJson('/api/catalog/products/does-not-exist')->assertNotFound();
    }

    public function test_catalog_filters_by_category_search_price_and_sort(): void
    {
        $category = $this->category(['name' => 'Laptops', 'slug' => 'laptops']);
        $this->product([
            'category_id' => $category->id,
            'name' => 'Laptop Compact',
            'slug' => 'laptop-compact',
            'price' => '500.00',
            'is_active' => true,
        ]);
        $this->product([
            'category_id' => $category->id,
            'name' => 'Laptop Pro',
            'slug' => 'laptop-pro',
            'price' => '900.00',
            'is_active' => true,
        ]);
        $this->product([
            'name' => 'Laptop Accessory',
            'slug' => 'laptop-accessory',
            'price' => '100.00',
            'is_active' => true,
        ]);

        $this->getJson('/api/catalog/products?category=laptops&search=Laptop&min_price=400&sort=price_desc')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Laptop Pro')
            ->assertJsonPath('data.1.name', 'Laptop Compact');
    }
}
