<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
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

    public function testLastItemCannotBeOversoldByTwoCustomers(): void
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

        $firstPayload = $this->checkoutPayload(['cart_id' => $firstCart->id]);
        $secondPayload = $this->checkoutPayload(['cart_id' => $secondCart->id]);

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

    public function testCheckoutUsesRowLockingWhenRunningOnMySql(): void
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
        $this->postJson('/api/checkout/order', $this->checkoutPayload(['cart_id' => $cart->id]), $this->idempotencyHeaders((string) Str::uuid()));

        $queries = collect(DB::connection()->getQueryLog())->pluck('query')->implode(' ');
        $this->assertStringContainsString('for update', strtolower($queries));
    }

    public function testClientSuppliedPricesAreIgnored(): void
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

        $order = $this->postJson('/api/checkout/order', array_merge($this->checkoutPayload(['cart_id' => $cart->id]), $tampered), $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertContains($order->status(), [200, 201, 422]);

        $created = Order::where('user_id', $user->id)->first();

        if (! $created) {
            $clean = $this->postJson('/api/checkout/order', $this->checkoutPayload(['cart_id' => $cart->id]), $this->idempotencyHeaders((string) Str::uuid()));
            $this->assertContains($clean->status(), [200, 201]);
            $created = Order::where('user_id', $user->id)->firstOrFail();
        }

        $this->assertSame('ETB', (string) $created->currency);
        $this->assertSame('500.00', (string) $this->value($created, ['grand_total', 'total']));
        $line = $created->items()->firstOrFail();
        $this->assertSame('500.00', (string) $this->value($line, ['unit_price', 'price']));
    }

    public function testRefreshDuringCheckoutPreservesCartAndDoesNotDuplicateOrder(): void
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

        $payload = $this->checkoutPayload(['cart_id' => $cart->id]);
        $key = (string) Str::uuid();

        $first = $this->postJson('/api/checkout/order', $payload, $this->idempotencyHeaders($key));
        $this->assertContains($first->status(), [200, 201]);

        $this->postJson('/api/checkout/order', $payload, $this->idempotencyHeaders($key));

        $this->assertSame(1, Order::count());
    }

    public function testAdminAvailabilityChangeDuringActiveCartPreventsCheckout(): void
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

        $response = $this->postJson('/api/checkout/order', $this->checkoutPayload(['cart_id' => $cart->id]), $this->idempotencyHeaders((string) Str::uuid()));

        $this->assertCheckoutRejected($response);
        $this->assertSame(0, Order::count());
    }

    public function testUnavailableVariantPurchaseIsRejected(): void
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

        $checkout = $this->postJson('/api/checkout/order', $this->checkoutPayload(['cart_id' => $cart->id]), $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertCheckoutRejected($checkout);
        $this->assertSame(0, Order::count());
    }

    public function testSuccessfulCheckoutCreatesOrderFromCart(): void
    {
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 5);

        $user = $this->customer();
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 2, '500.00');

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/checkout/order', $this->checkoutPayload(['cart_id' => $cart->id]), $this->idempotencyHeaders((string) Str::uuid()));
        $this->assertContains($response->status(), [200, 201]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('1000.00', (string) $this->value($order, ['grand_total', 'total']));
        $this->assertSame(2, (int) $order->items()->firstOrFail()->quantity);
        $this->assertInstanceOf(Inventory::class, $inventory->fresh());
    }
}
