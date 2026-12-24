<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_duplicate_gateway_webhook_is_idempotent(): void
    {
        putenv('SANDBOX_WEBHOOK_SECRET=test-webhook-secret');
        putenv('PAYMENT_WEBHOOK_SECRET=test-webhook-secret');
        $_ENV['SANDBOX_WEBHOOK_SECRET'] = 'test-webhook-secret';
        $_ENV['PAYMENT_WEBHOOK_SECRET'] = 'test-webhook-secret';
        $_SERVER['SANDBOX_WEBHOOK_SECRET'] = 'test-webhook-secret';
        $_SERVER['PAYMENT_WEBHOOK_SECRET'] = 'test-webhook-secret';
        config([
            'services.payments.gateways.sandbox.webhook_secret' => 'test-webhook-secret',
            'services.payments.webhook_secret' => 'test-webhook-secret',
        ]);

        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        $order = $this->order($user, [
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'grand_total' => '500.00',
            'total' => '500.00',
        ]);
        $this->orderItem($order, $product, $variant, 1);
        $payment = $this->payment($order, [
            'gateway_reference' => 'WEBHOOK-REF-1',
            'reference' => 'WEBHOOK-REF-1',
            'amount' => '500.00',
        ]);

        $body = (string) json_encode([
            'event' => 'payment.succeeded',
            'reference' => 'WEBHOOK-REF-1',
            'order_id' => $order->id,
            'status' => 'captured',
            'amount' => '500.00',
            'currency' => 'ETB',
        ]);
        $server = $this->serverHeaders($this->webhookHeaders('evt-'.Str::uuid(), $body, $this->webhookSecret()));

        $first = $this->call('POST', '/api/webhooks/sandbox', [], [], [], $server, $body);
        $second = $this->call('POST', '/api/webhooks/sandbox', [], [], [], $server, $body);

        $this->assertContains($first->status(), [200, 201, 202, 204]);
        $this->assertContains($second->status(), [200, 201, 202, 204]);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame(1, PaymentTransaction::where('payment_id', $payment->id)->count());

        $order->refresh();
        $statuses = [(string) $order->status, (string) $order->payment_status];
        $this->assertTrue(in_array('paid', $statuses, true) || in_array('captured', $statuses, true));
    }

    public function test_failed_payment_releases_reserved_stock_and_marks_order_failed(): void
    {
        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 4, [
            'reserved' => 1,
            'reserved_quantity' => 1,
        ]);
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1);

        $order = $this->order($user, [
            'cart_id' => $cart->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'grand_total' => '500.00',
            'total' => '500.00',
        ]);
        $this->orderItem($order, $product, $variant, 1);

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/payments/'.$order->id.'/confirm', [
            'gateway' => 'sandbox',
            'reference' => 'FAILED-REF-1',
            'simulate_failure' => true,
        ], $this->idempotencyHeaders((string) Str::uuid()));

        $this->assertContains($response->status(), [200, 201]);

        $order->refresh();
        $inventory->refresh();
        $reserved = (int) $this->value($inventory, ['reserved_quantity', 'reserved'], 0);

        $this->assertSame('failed', (string) $order->status);
        $this->assertSame(0, $reserved);
        $this->assertSame(5, (int) $inventory->quantity + $reserved);
        $this->assertTrue(InventoryMovement::where('inventory_id', $inventory->id)->exists());
        $this->assertSame(1, CartItem::query()->where('cart_id', $cart->id)->count());
    }

    public function test_successful_confirmation_pays_order_once(): void
    {
        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 4, [
            'reserved' => 1,
            'reserved_quantity' => 1,
        ]);
        $cart = $this->cart($user);
        $this->cartItem($cart, $product, $variant, 1);

        $order = $this->order($user, [
            'cart_id' => $cart->id,
            'status' => 'pending',
            'grand_total' => '500.00',
            'total' => '500.00',
        ]);
        $this->orderItem($order, $product, $variant, 1);

        Sanctum::actingAs($user, ['*']);

        $payload = [
            'gateway' => 'sandbox',
            'reference' => 'PAID-REF-1',
        ];
        $key = (string) Str::uuid();

        $response = $this->postJson('/api/payments/'.$order->id.'/confirm', $payload, $this->idempotencyHeaders($key));
        $this->assertContains($response->status(), [200, 201]);

        $this->postJson('/api/payments/'.$order->id.'/confirm', $payload, $this->idempotencyHeaders($key));

        $this->assertSame(1, Payment::where('order_id', $order->id)->count());

        $order->refresh();
        $inventory->refresh();
        $statuses = [(string) $order->status, (string) $order->payment_status];
        $this->assertTrue(in_array('paid', $statuses, true) || in_array('captured', $statuses, true));
        $this->assertSame(4, (int) $inventory->quantity);
        $this->assertSame(0, CartItem::query()->where('cart_id', $cart->id)->count());
        $this->assertInstanceOf(Order::class, $order);
    }
}
