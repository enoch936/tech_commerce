<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\DeliveryZone;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_last_item_cannot_be_oversold_by_two_customers(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 1);

        $first = $this->customer();
        $second = $this->customer();
        $firstCart = $this->cart($first);
        $secondCart = $this->cart($second);
        $this->cartItem($firstCart, $product, $variant, 1);
        $this->cartItem($secondCart, $product, $variant, 1);

        $firstPayload = $this->checkoutPayload();
        $secondPayload = $this->checkoutPayload();

        Sanctum::actingAs($first, ['*']);
        $firstResponse = $this->postJson('/api/checkout/order', $firstPayload, $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertContains($firstResponse->status(), [200, 201]);

        Sanctum::actingAs($second, ['*']);
        $secondResponse = $this->postJson('/api/checkout/order', $secondPayload, $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertContains($secondResponse->status(), [400, 409, 422]);

        $this->assertSame(1, Order::count());
        $this->assertSame(1, (int) OrderItem::sum('quantity'));

        $inventory->refresh();
        $this->assertLessThanOrEqual(1, (int) $inventory->quantity + (int) $this->value($inventory, ['reserved', 'reserved_quantity'], 0));
    }

    public function test_checkout_uses_row_locking_when_running_on_my_sql(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('FOR UPDATE assertions require a MySQL connection.');
        }

        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 1);

        $user = $this->customer();
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1);

        Sanctum::actingAs($user, ['*']);

        DB::connection()->enableQueryLog();
        $this->postJson('/api/checkout/order', $this->checkoutPayload(), $this->idempotencyHeaders((string) Str::uuid()));

        $queries = collect(DB::connection()->getQueryLog())->pluck('query')->implode(' ');
        $this->assertStringContainsString('for update', strtolower($queries));
    }

    public function test_client_supplied_prices_are_ignored(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $user = $this->customer();
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1, '500.00');

        Sanctum::actingAs($user, ['*']);

        $tampered = [
            'cart_id' => $cart->id,
            'price' => '0.01',
            'unit_price' => '0.01',
            'subtotal' => '0.01',
            'total' => '0.01',
            'grand_total' => '0.01',
            'discount_total' => '999.99',
            'currency' => 'USD',
        ];

        $quote = $this->postJson('/api/checkout/quote', $tampered);
        $this->assertContains($quote->status(), [200, 201, 422]);

        if (in_array($quote->status(), [200, 201], true)) {
            $quoteBody = (string) json_encode($quote->json());
            $this->assertStringNotContainsString('0.01', $quoteBody);
            $this->assertStringContainsString('500', $quoteBody);
        }

        $order = $this->postJson('/api/checkout/order', array_merge($this->checkoutPayload(), $tampered), $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertContains($order->status(), [200, 201, 422]);

        $created = Order::where('user_id', $user->id)->first();

        if (! $created) {
            $clean = $this->postJson('/api/checkout/order', $this->checkoutPayload(), $this->idempotencyHeaders((string) Str::uuid()));
            $this->assertContains($clean->status(), [200, 201]);
            $created = Order::where('user_id', $user->id)->firstOrFail();
        }

        $this->assertSame('ETB', (string) $created->currency);
        $this->assertSame('500.00', (string) $this->value($created, ['grand_total', 'total']));
        $line = $created->items()->firstOrFail();
        $this->assertSame('500.00', (string) $this->value($line, ['unit_price', 'price']));
    }

    public function test_refresh_during_checkout_preserves_cart_and_does_not_duplicate_order(): void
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

        $this->getJson('/api/cart')->assertOk();
        $this->getJson('/api/cart')->assertOk();
        $this->assertSame(0, Order::count());

        $cart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(1, CartItem::where('cart_id', $cart->id)->count());

        $payload = $this->checkoutPayload();
        $key = (string) Str::uuid();

        $first = $this->postJson('/api/checkout/order', $payload, $this->idempotencyHeaders($key));
        $this->assertContains($first->status(), [200, 201]);

        $this->postJson('/api/checkout/order', $payload, $this->idempotencyHeaders($key));

        $this->assertSame(1, Order::count());
        $this->assertSame(1, CartItem::where('cart_id', $cart->id)->count());
    }

    public function test_admin_availability_change_during_active_cart_prevents_checkout(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $user = $this->customer();
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1, '500.00');

        $product->is_active = false;
        $product->is_in_stock = false;
        $product->save();

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/checkout/order', $this->checkoutPayload(), $this->idempotencyHeaders((string) Str::uuid()));

        $this->assertCheckoutRejected($response);
        $this->assertSame(0, Order::count());
    }

    public function test_unavailable_variant_purchase_is_rejected(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00', 'is_active' => false]);
        $this->inventory($product, $variant, 5);

        $user = $this->customer();
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1, '500.00');

        Sanctum::actingAs($user, ['*']);

        $add = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->assertContains($add->status(), [400, 409, 422]);

        $checkout = $this->postJson('/api/checkout/order', $this->checkoutPayload(), $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertCheckoutRejected($checkout);
        $this->assertSame(0, Order::count());
    }

    public function test_successful_checkout_creates_order_from_cart(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 5);

        $user = $this->customer();
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 2, '500.00');

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/checkout/order', $this->checkoutPayload(), $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertContains($response->status(), [200, 201]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('1000.00', (string) $this->value($order, ['grand_total', 'total']));
        $this->assertSame(2, (int) $order->items()->firstOrFail()->quantity);
        $this->assertInstanceOf(Inventory::class, $inventory->fresh());
    }

    public function test_checkout_quote_uses_delivery_zone_for_entered_city(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $user = $this->customer();
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1);

        DeliveryZone::query()->create([
            'name' => 'Test Regional Zone',
            'city' => 'Adama',
            'fee' => 450,
            'free_shipping_threshold' => 20000,
            'estimated_days' => '2-4 business days',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/checkout/quote', ['city' => 'Adama'])
            ->assertOk()
            ->assertJsonPath('shipping', 450);
    }

    public function test_expired_pending_order_releases_stock_and_keeps_cart(): void
    {
        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 4, ['reserved' => 1]);
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1);
        $order = $this->order($user, [
            'cart_id' => $cart->id,
            'placed_at' => now()->subMinutes(61),
        ]);
        $this->orderItem($order, $product, $variant, 1);

        app(\App\Jobs\ReleaseExpiredCarts::class)->handle(app(\App\Services\OrderService::class));

        $this->assertSame('cancelled', (string) $order->fresh()->status);
        $this->assertSame(0, (int) $inventory->fresh()->reserved);
        $this->assertSame(1, CartItem::query()->where('cart_id', $cart->id)->count());
    }
}
