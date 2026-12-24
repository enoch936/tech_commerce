<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class PaymentGatewayIntegrationTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_unconfigured_real_gateways_refuse_to_charge(): void
    {
        config([
            'services.payments.gateways.chapa.secret' => '',
            'services.payments.gateways.telebirr.enabled' => false,
            'services.payments.gateways.cbebirr.enabled' => false,
            'services.payments.gateways.card.secret' => '',
        ]);

        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 5);

        Sanctum::actingAs($user, ['*']);

        foreach (['chapa', 'telebirr', 'cbebirr', 'card'] as $gateway) {
            $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00']);
            $this->orderItem($order, $product, $variant, 1);

            $this->postJson('/api/payments/'.$order->id.'/confirm', [
                'gateway' => $gateway,
            ])->assertStatus(503)
                ->assertJsonPath('error', 'payment_gateway_not_configured');

            $this->assertSame('pending', (string) $order->fresh()->status);
            $this->assertSame(0, Payment::where('order_id', $order->id)->count());
        }
    }

    public function test_sandbox_gateway_refuses_to_charge_when_sandbox_mode_is_disabled(): void
    {
        $originalEnv = $this->app->environment();
        $originalSandbox = config('services.payments.sandbox_ui');
        $this->app->instance('env', 'production');
        config(['services.payments.sandbox_ui' => false]);

        try {
            $user = $this->customer();
            $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00']);
            Sanctum::actingAs($user, ['*']);

            // Plain HTTP in production redirects to HTTPS (HSTS/HTTPS enforcement).
            $this->postJson('http://localhost/api/payments/'.$order->id.'/confirm', [
                'gateway' => 'sandbox',
            ])->assertStatus(301);

            // Over HTTPS in production with sandbox disabled, sandbox refuses to charge (503).
            $this->postJson('https://localhost/api/payments/'.$order->id.'/confirm', [
                'gateway' => 'sandbox',
            ])->assertStatus(503)
                ->assertJsonPath('error', 'payment_gateway_not_configured');

            $this->assertSame('pending', (string) $order->fresh()->status);
        } finally {
            $this->app->instance('env', $originalEnv);
            config(['services.payments.sandbox_ui' => $originalSandbox]);
        }
    }

    public function test_sandbox_gateway_charges_in_production_when_sandbox_mode_is_active(): void
    {
        $originalEnv = $this->app->environment();
        $originalSandbox = config('services.payments.sandbox_ui');
        $this->app->instance('env', 'production');
        config(['services.payments.sandbox_ui' => true]);

        try {
            $user = $this->customer();
            $product = $this->product(['price' => '500.00']);
            $variant = $this->variant($product, ['price' => '500.00']);
            $inventory = $this->inventory($product, $variant, 4, [
                'reserved' => 1,
                'reserved_quantity' => 1,
            ]);
            $order = $this->order($user, [
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'grand_total' => '500.00',
                'total' => '500.00',
            ]);
            $this->orderItem($order, $product, $variant, 1);
            Sanctum::actingAs($user, ['*']);

            $response = $this->postJson('https://localhost/api/payments/'.$order->id.'/confirm', [
                'gateway' => 'sandbox',
            ])->assertOk()->assertJsonPath('data.status', 'captured');

            $this->assertContains($response->status(), [200, 201]);
            $statuses = [(string) $order->fresh()->status, (string) $order->fresh()->payment_status];
            $this->assertTrue(in_array('paid', $statuses, true) || in_array('captured', $statuses, true));
            $this->assertSame(4, (int) $inventory->fresh()->quantity);
        } finally {
            $this->app->instance('env', $originalEnv);
            config(['services.payments.sandbox_ui' => $originalSandbox]);
        }
    }

    public function test_gateways_status_endpoint_does_not_leak_secrets(): void
    {
        config([
            'services.payments.gateways.chapa.secret' => 'CHASECK_TEST_SUPER_SECRET_123',
            'services.payments.gateways.card.secret' => '',
        ]);

        $response = $this->getJson('/api/payments/gateways')->assertOk();
        $body = (string) $response->getContent();

        $this->assertStringNotContainsString('CHASECK_TEST_SUPER_SECRET_123', $body);
        $this->assertTrue(collect($response->json('data'))->firstWhere('key', 'chapa')['configured']);
        $this->assertFalse(collect($response->json('data'))->firstWhere('key', 'card')['configured']);
        $this->assertFalse(collect($response->json('data'))->firstWhere('key', 'cbebirr')['configured']);
    }

    public function test_chapa_initialize_leaves_order_pending_and_server_verify_captures_it(): void
    {
        config([
            'services.payments.gateways.chapa.base_url' => 'https://api.chapa.co',
            'services.payments.gateways.chapa.secret' => 'CHASECK_TEST_KEY',
        ]);

        Http::fake([
            'https://api.chapa.co/v1/transaction/initialize' => Http::response([
                'status' => 'success',
                'data' => [
                    'checkout_url' => 'https://checkout.chapa.co/checkout/payment/test-session-123',
                ],
            ], 200),
            'https://api.chapa.co/v1/transaction/verify/*' => Http::response([
                'status' => 'success',
                'message' => 'Payment details',
                'data' => [
                    'status' => 'success',
                    'amount' => 500.00,
                    'currency' => 'ETB',
                    'tx_ref' => 'CHAPA-TEST-REF',
                    'reference' => 'AP123456',
                ],
            ], 200),
        ]);

        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 4, ['reserved' => 1]);
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00', 'currency' => 'ETB']);
        $this->orderItem($order, $product, $variant, 1);

        Sanctum::actingAs($user, ['*']);

        $init = $this->postJson('/api/payments/'.$order->id.'/confirm', [
            'gateway' => 'chapa',
            'reference' => 'CHAPA-TEST-REF',
        ])->assertOk();

        $init->assertJsonPath('data.status', 'pending');
        $init->assertJsonPath('data.checkout_url', 'https://checkout.chapa.co/checkout/payment/test-session-123');

        // Redirect initialisation must NEVER mark order paid or capture stock.
        $this->assertSame(OrderStatus::Pending->value, (string) $order->fresh()->status);
        $this->assertSame(1, (int) $inventory->fresh()->reserved);

        // Server-to-server verification marks order paid and captures reserved stock.
        $this->postJson('/api/payments/'.$order->id.'/verify')
            ->assertOk()
            ->assertJsonPath('data.status', 'captured');

        $this->assertSame(OrderStatus::Paid->value, (string) $order->fresh()->status);
        $this->assertSame(0, (int) $inventory->fresh()->reserved);
    }

    public function test_chapa_amount_mismatch_during_verify_is_rejected(): void
    {
        config([
            'services.payments.gateways.chapa.base_url' => 'https://api.chapa.co',
            'services.payments.gateways.chapa.secret' => 'CHASECK_TEST_KEY',
        ]);

        Http::fake([
            'https://api.chapa.co/v1/transaction/initialize' => Http::response([
                'status' => 'success',
                'data' => ['checkout_url' => 'https://checkout.chapa.co/checkout/payment/mismatch'],
            ], 200),
            'https://api.chapa.co/v1/transaction/verify/*' => Http::response([
                'status' => 'success',
                'data' => [
                    'status' => 'success',
                    'amount' => 10.00,
                    'currency' => 'ETB',
                    'tx_ref' => 'CHAPA-MISMATCH',
                ],
            ], 200),
        ]);

        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 4, ['reserved' => 1]);
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00', 'currency' => 'ETB']);
        $this->orderItem($order, $product, $variant, 1);

        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/payments/'.$order->id.'/confirm', [
            'gateway' => 'chapa',
            'reference' => 'CHAPA-MISMATCH',
        ])->assertOk();

        $this->postJson('/api/payments/'.$order->id.'/verify')
            ->assertStatus(422)
            ->assertJsonPath('error', 'payment_amount_mismatch');

        $this->assertSame(OrderStatus::Pending->value, (string) $order->fresh()->status);
    }

    public function test_stripe_card_hosted_checkout_and_verify_flow(): void
    {
        config([
            'services.payments.gateways.card.secret' => 'sk_test_example',
            'services.payments.gateways.card.webhook_secret' => 'whsec_test_example',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_123' => Http::response([
                'id' => 'cs_test_123',
                'status' => 'complete',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_123',
                'amount_total' => 50000,
                'currency' => 'etb',
            ], 200),
        ]);

        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 4, ['reserved' => 1]);
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00', 'currency' => 'ETB']);
        $this->orderItem($order, $product, $variant, 1);

        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/payments/'.$order->id.'/confirm', [
            'gateway' => 'card',
        ])->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.reference', 'cs_test_123')
            ->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/pay/cs_test_123');

        $this->assertSame(OrderStatus::Pending->value, (string) $order->fresh()->status);

        $this->postJson('/api/payments/'.$order->id.'/verify')
            ->assertOk()
            ->assertJsonPath('data.status', 'captured');

        $this->assertSame(OrderStatus::Paid->value, (string) $order->fresh()->status);
        $this->assertSame(0, (int) $inventory->fresh()->reserved);
    }

    public function test_raw_card_fields_are_rejected_by_confirm_payment_request(): void
    {
        $user = $this->customer();
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00']);
        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/payments/'.$order->id.'/confirm', [
            'gateway' => 'card',
            'card_number' => '4242424242424242',
            'cvv' => '123',
        ])->assertStatus(422);
    }
}
