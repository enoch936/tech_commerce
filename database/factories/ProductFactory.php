<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->unique()->catchPhrase();

        return [
            'category_id' => Category::factory(),
            'brand_id' => null,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'sku' => strtoupper(Str::random(12)),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 20, 2000),
            'compare_at_price' => fake()->optional()->randomFloat(2, 30, 2500),
            'cost_price' => fake()->optional()->randomFloat(2, 10, 1500),
            'currency' => 'ETB',
            'is_active' => true,
            'is_featured' => fake()->boolean(20),
            'is_in_stock' => true,
            'stock_quantity' => fake()->numberBetween(0, 200),
            'low_stock_threshold' => 5,
            'rating_average' => fake()->randomFloat(2, 3, 5),
            'rating_count' => fake()->numberBetween(0, 500),
            'badge' => fake()->optional()->word(),
            'primary_image_url' => null,
            'meta' => null,
            'published_at' => now(),
        ];
    }
}
