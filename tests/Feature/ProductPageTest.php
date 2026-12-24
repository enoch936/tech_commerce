<?php

namespace Tests\Feature;

use App\Models\DeliveryZone;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_product_page_shows_gallery_colours_specs_delivery_and_verified_reviews(): void
    {
        $category = $this->category(['name' => 'Laptops', 'slug' => 'laptops']);
        $product = $this->product([
            'category_id' => $category->id,
            'name' => 'Aero 16',
            'slug' => 'aero-16',
            'price' => '800.00',
            'compare_at_price' => '1000.00',
            'is_active' => true,
            'is_in_stock' => true,
            'stock_quantity' => 6,
        ]);

        ProductAttribute::query()->create(['product_id' => $product->id, 'name' => 'Processor', 'value' => 'Intel Core 7', 'sort_order' => 0]);

        $colour = ProductOption::query()->create(['product_id' => $product->id, 'name' => 'Colour', 'slug' => 'colour', 'type' => 'colour', 'sort_order' => 0]);
        $black = ProductOptionValue::query()->create(['product_option_id' => $colour->id, 'value' => 'Black', 'slug' => 'black', 'hex' => '#111111', 'sort_order' => 0]);
        $silver = ProductOptionValue::query()->create(['product_option_id' => $colour->id, 'value' => 'Silver', 'slug' => 'silver', 'hex' => '#cccccc', 'sort_order' => 1]);

        $blackVariant = $this->variant($product, ['name' => 'Black', 'price' => '800.00', 'compare_at_price' => '1000.00', 'stock_quantity' => 4]);
        $blackVariant->optionValues()->attach($black->id);
        $silverVariant = $this->variant($product, ['name' => 'Silver', 'price' => '850.00', 'compare_at_price' => '1000.00', 'stock_quantity' => 0]);
        $silverVariant->optionValues()->attach($silver->id);

        ProductImage::query()->create(['product_id' => $product->id, 'url' => '/storage/products/aero-black.webp', 'alt_text' => 'Aero 16 Black', 'sort_order' => 0, 'is_primary' => true, 'colour_option_value_id' => $black->id]);
        ProductImage::query()->create(['product_id' => $product->id, 'url' => '/storage/products/aero-silver.webp', 'alt_text' => 'Aero 16 Silver', 'sort_order' => 1, 'is_primary' => false, 'colour_option_value_id' => $silver->id]);

        DeliveryZone::query()->create(['name' => 'Addis Ababa', 'city' => 'Addis Ababa', 'fee' => '150.00', 'estimated_days' => 1, 'is_active' => true, 'sort_order' => 0]);

        $buyer = $this->customer(['name' => 'Hana Verified']);
        Review::query()->create(['product_id' => $product->id, 'user_id' => $buyer->id, 'rating' => 5, 'title' => 'Excellent machine', 'body' => 'Fast and cool.', 'is_approved' => true, 'is_verified_purchase' => true]);
        Review::query()->create(['product_id' => $product->id, 'user_id' => $this->customer(['name' => 'Unverified Person'])->id, 'rating' => 1, 'title' => 'Not a buyer', 'body' => 'Should stay hidden.', 'is_approved' => true, 'is_verified_purchase' => false]);

        $response = $this->get('/products/aero-16')->assertOk();

        $response->assertSee('Aero 16', false)
            ->assertSee('/storage/products/aero-black.webp', false)
            ->assertSee('/storage/products/aero-silver.webp', false)
            ->assertSee('-20%', false)
            ->assertSee('Intel Core 7', false)
            ->assertSee('Specifications', false)
            ->assertSee('Addis Ababa', false)
            ->assertSee('Hana Verified', false)
            ->assertSee('Verified purchase', false)
            ->assertSee('id="pdData"', false)
            ->assertDontSee('Unverified Person', false)
            ->assertDontSee('Should stay hidden.', false)
            ->assertDontSee('images.unsplash.com', false);

        $this->assertStringContainsString('"colours":[{"id":', $response->getContent());
    }

    public function test_product_page_hides_rating_when_no_verified_reviews_and_returns_404_for_missing_or_inactive(): void
    {
        $product = $this->product(['name' => 'Plain Model', 'slug' => 'plain-model', 'rating_average' => '4.90', 'rating_count' => 12]);
        $this->product(['name' => 'Hidden Model', 'slug' => 'hidden-model', 'is_active' => false]);

        $this->get('/products/plain-model')
            ->assertOk()
            ->assertSee('Plain Model', false)
            ->assertDontSee('out of 5', false)
            ->assertDontSee('id="pdRating"', false);

        $this->get('/products/hidden-model')->assertNotFound();
        $this->get('/products/missing-model')->assertNotFound();
    }

    public function test_wishlist_toggle_returns_json_for_signed_in_customers(): void
    {
        $product = $this->product(['name' => 'Wishlist Laptop', 'slug' => 'wishlist-laptop']);
        $customer = $this->customer();

        $this->actingAs($customer)
            ->postJson('/account/wishlist/'.$product->id)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('wishlisted', true);

        $this->assertDatabaseHas('wishlist_items', ['product_id' => $product->id]);

        $this->actingAs($customer)
            ->postJson('/account/wishlist/'.$product->id)
            ->assertOk()
            ->assertJsonPath('wishlisted', false);

        $this->assertDatabaseMissing('wishlist_items', ['product_id' => $product->id]);
    }
}
