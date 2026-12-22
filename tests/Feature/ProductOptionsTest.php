<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class ProductOptionsTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_admin_can_create_colour_and_storage_options_with_variant_matrix(): void
    {
        $category = $this->category();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Matrix Laptop',
            'slug' => 'matrix-laptop',
            'price' => '900.00',
            'stock_quantity' => 10,
            'is_active' => true,
            'options' => [
                [
                    'name' => 'Colour',
                    'type' => 'colour',
                    'values' => [
                        ['value' => 'Black', 'hex' => '#111111'],
                        ['value' => 'Silver', 'hex' => '#C0C0C0'],
                    ],
                ],
                [
                    'name' => 'Storage',
                    'type' => 'text',
                    'values' => [
                        ['value' => '256 GB', 'hex' => null],
                        ['value' => '512 GB', 'hex' => null],
                    ],
                ],
            ],
            'variants' => [
                [
                    'name' => 'Black / 256 GB',
                    'sku' => 'ML-BLK-256',
                    'price' => '900.00',
                    'stock_quantity' => 3,
                    'attributes' => ['Colour' => 'Black', 'Storage' => '256 GB'],
                ],
                [
                    'name' => 'Black / 512 GB',
                    'sku' => 'ML-BLK-512',
                    'price' => '1000.00',
                    'stock_quantity' => 2,
                    'attributes' => ['Colour' => 'Black', 'Storage' => '512 GB'],
                ],
                [
                    'name' => 'Silver / 256 GB',
                    'sku' => 'ML-SLV-256',
                    'price' => '900.00',
                    'stock_quantity' => 3,
                    'attributes' => ['Colour' => 'Silver', 'Storage' => '256 GB'],
                ],
                [
                    'name' => 'Silver / 512 GB',
                    'sku' => 'ML-SLV-512',
                    'price' => '1000.00',
                    'stock_quantity' => 2,
                    'attributes' => ['Colour' => 'Silver', 'Storage' => '512 GB'],
                ],
            ],
        ]);

        $response->assertRedirect();
        $product = Product::where('slug', 'matrix-laptop')->firstOrFail();

        $this->assertDatabaseCount('product_options', 2);
        $this->assertDatabaseCount('product_option_values', 4);
        $this->assertSame(4, ProductVariant::where('product_id', $product->id)->count());
        $this->assertSame(4, $product->options()->withCount('values')->get()->sum('values_count'));

        $black = ProductOptionValue::where('value', 'Black')->firstOrFail();
        $this->assertSame('#111111', $black->hex);
    }

    public function test_variant_option_combinations_must_be_unique(): void
    {
        $category = $this->category();
        $product = $this->product(['category_id' => $category->id]);

        $response = $this->actingAs($this->admin())->patch(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'price' => '900.00',
            'stock_quantity' => 10,
            'variants' => [
                [
                    'name' => 'Duplicate',
                    'sku' => 'DUP-1',
                    'price' => '900.00',
                    'stock_quantity' => 1,
                    'attributes' => ['Colour' => 'Black', 'Storage' => '256 GB'],
                ],
                [
                    'name' => 'Duplicate',
                    'sku' => 'DUP-2',
                    'price' => '900.00',
                    'stock_quantity' => 1,
                    'attributes' => ['Colour' => 'Black', 'Storage' => '256 GB'],
                ],
            ],
        ]);

        $response->assertSessionHasErrors('variants');
    }
}
