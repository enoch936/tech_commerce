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

    public function test_cart_uses_server_prices_and_supports_quantity_changes(): void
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

    public function test_unavailable_variant_cannot_be_added_to_cart(): void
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

    public function test_guest_can_maintain_isolated_cart_with_guest_token(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $guestA = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertStatus(201);

        $tokenA = (string) $guestA->headers->get('X-Cart-Token');
        $this->assertNotSame('', $tokenA);

        $itemId = (int) $guestA->json('items.0.id');

        $guestB = $this->getJson('/api/cart')->assertOk();
        $this->assertSame(0, (int) $guestB->json('item_count'));

        $this->patchJson('/api/cart/items/'.$itemId, ['quantity' => 2], [
            'X-Cart-Token' => 'wrong-guest-token',
        ])->assertStatus(422);

        $this->getJson('/api/cart', ['X-Cart-Token' => $tokenA])
            ->assertOk()
            ->assertJsonPath('item_count', 1);
    }
}
