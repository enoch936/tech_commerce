<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class CartTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function testCartUsesServerPricesAndSupportsQuantityChanges(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $user = $this->customer();
        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertStatus(201);

        $cart = Cart::where('user_id', $user->id)->firstOrFail();
        $item = $cart->items()->firstOrFail();

        $this->assertSame('500.00', number_format((float) $this->value($item, ['unit_price', 'price']), 2, '.', ''));
        $this->assertSame('500.00', number_format((float) $this->value($item, ['line_total', 'total']), 2, '.', ''));

        $this->getJson('/api/cart')->assertOk()->assertSee($product->name, false);

        $this->patchJson('/api/cart/items/'.$item->id, ['quantity' => 2])->assertOk();
        $this->assertSame(2, (int) $item->fresh()->quantity);
        $this->assertSame('1000.00', number_format((float) $this->value($item->fresh(), ['line_total', 'total']), 2, '.', ''));

        $this->deleteJson('/api/cart/items/'.$item->id)->assertOk();
        $this->assertSame(0, CartItem::where('cart_id', $cart->id)->count());
    }

    public function testUnavailableVariantCannotBeAddedToCart(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00', 'is_active' => false]);
        $this->inventory($product, $variant, 5);

        $user = $this->customer();
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->assertContains($response->status(), [400, 409, 422]);
        $this->assertSame(0, CartItem::count());
    }

    public function testCartRequiresAuthentication(): void
    {
        $this->getJson('/api/cart')->assertUnauthorized();
    }
}
