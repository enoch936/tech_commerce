<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidUploadException;
use App\Jobs\ProcessPaymentWebhook;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SecureUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class SecurityDoctrineTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    private function setSandboxWebhookSecret(string $secret = 'wh-test-secret'): void
    {
        config([
            'services.payments.gateways.sandbox.webhook_secret' => $secret,
            'services.payments.webhook_secret' => $secret,
        ]);
    }

    public function test_forged_webhook_signature_returns_401_and_never_queues_job(): void
    {
        Queue::fake();
        $this->setSandboxWebhookSecret();

        $user = $this->customer();
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00']);

        $body = (string) json_encode([
            'event' => 'payment.succeeded',
            'reference' => 'FORGED-1',
            'order_id' => $order->id,
            'status' => 'captured',
            'amount' => '500.00',
            'currency' => 'ETB',
        ]);

        $response = $this->call('POST', '/api/webhooks/sandbox', [], [], [], $this->serverHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Payment-Timestamp' => (string) time(),
            'X-Payment-Signature' => 'sha256='.str_repeat('a', 64),
        ]), $body);

        $response->assertUnauthorized();
        Queue::assertNothingPushed();
        $this->assertSame(0, Payment::count());
        $this->assertSame(OrderStatus::Pending->value, (string) $order->fresh()->status);
        $this->assertTrue(AuditLog::where('event', 'webhook_verification_failed')->exists());
    }

    public function test_modified_webhook_body_returns_401_and_never_queues_job(): void
    {
        Queue::fake();
        $secret = 'wh-test-secret';
        $this->setSandboxWebhookSecret($secret);

        $user = $this->customer();
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00']);

        $originalBody = (string) json_encode([
            'event' => 'payment.succeeded',
            'reference' => 'TAMPER-1',
            'order_id' => $order->id,
            'status' => 'captured',
            'amount' => '500.00',
            'currency' => 'ETB',
        ]);
        $tamperedBody = str_replace('500.00', '1.00', $originalBody);
        $headers = $this->webhookHeaders('evt-tamper', $originalBody, $secret);

        $this->call('POST', '/api/webhooks/sandbox', [], [], [], $this->serverHeaders($headers), $tamperedBody)
            ->assertUnauthorized();

        Queue::assertNothingPushed();
        $this->assertSame(OrderStatus::Pending->value, (string) $order->fresh()->status);
    }

    public function test_stale_webhook_timestamp_returns_401(): void
    {
        Queue::fake();
        $secret = 'wh-test-secret';
        $this->setSandboxWebhookSecret($secret);

        $user = $this->customer();
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00']);

        $body = (string) json_encode([
            'event' => 'payment.succeeded',
            'reference' => 'STALE-1',
            'order_id' => $order->id,
            'status' => 'captured',
            'amount' => '500.00',
            'currency' => 'ETB',
        ]);
        $staleTimestamp = (string) (time() - 360);
        $signature = hash_hmac('sha256', $staleTimestamp.'.'.$body, $secret);

        $this->call('POST', '/api/webhooks/sandbox', [], [], [], $this->serverHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Payment-Timestamp' => $staleTimestamp,
            'X-Payment-Signature' => 'sha256='.$signature,
        ]), $body)->assertUnauthorized();

        Queue::assertNothingPushed();
        $this->assertSame(OrderStatus::Pending->value, (string) $order->fresh()->status);
    }

    public function test_valid_and_replayed_webhook_changes_state_once(): void
    {
        $secret = 'wh-test-secret';
        $this->setSandboxWebhookSecret($secret);

        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $inventory = $this->inventory($product, $variant, 4, ['reserved' => 1]);
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00', 'currency' => 'ETB']);
        $this->orderItem($order, $product, $variant, 1);

        $body = (string) json_encode([
            'event' => 'payment.succeeded',
            'reference' => 'VALID-REF-1',
            'order_id' => $order->id,
            'status' => 'captured',
            'amount' => '500.00',
            'currency' => 'ETB',
        ]);
        $server = $this->serverHeaders($this->webhookHeaders('evt-valid', $body, $secret));

        $this->call('POST', '/api/webhooks/sandbox', [], [], [], $server, $body)
            ->assertOk()
            ->assertJsonPath('status', 'processed');

        $this->call('POST', '/api/webhooks/sandbox', [], [], [], $server, $body)
            ->assertOk()
            ->assertJsonPath('status', 'duplicate');

        $this->assertSame(OrderStatus::Paid->value, (string) $order->fresh()->status);
        $this->assertSame(0, (int) $inventory->fresh()->reserved);
        $this->assertSame(1, PaymentTransaction::where('gateway_reference', 'VALID-REF-1')->count());
        $this->assertTrue(AuditLog::where('event', 'webhook_replay_rejected')->exists());
    }

    public function test_audit_hash_chain_detects_tampered_entries(): void
    {
        $logger = app(AuditLogger::class);
        $logger->record('chain_test_first', null, null, ['status' => 'safe']);
        $logger->record('chain_test_second', null, null, ['status' => 'safe']);

        $first = AuditLog::query()->orderBy('id')->firstOrFail();
        $this->assertSame(2, $logger->verifyChain()['checked']);

        DB::table('audit_logs')
            ->where('id', $first->id)
            ->update(['new_values' => json_encode(['status' => 'changed'])]);

        $verification = $logger->verifyChain();
        $this->assertFalse($verification['valid']);
        $this->assertSame((int) $first->id, $verification['broken_id']);
    }

    public function test_webhook_amount_mismatch_is_rejected_and_logged(): void
    {
        $secret = 'wh-test-secret';
        $this->setSandboxWebhookSecret($secret);

        $user = $this->customer();
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00', 'currency' => 'ETB']);

        $body = (string) json_encode([
            'event' => 'payment.succeeded',
            'reference' => 'MISMATCH-WH-1',
            'order_id' => $order->id,
            'status' => 'captured',
            'amount' => '5.00',
            'currency' => 'ETB',
        ]);
        $server = $this->serverHeaders($this->webhookHeaders('evt-mismatch', $body, $secret));

        $this->call('POST', '/api/webhooks/sandbox', [], [], [], $server, $body)
            ->assertStatus(422)
            ->assertJsonPath('error', 'payment_amount_mismatch');

        $this->assertSame(OrderStatus::Pending->value, (string) $order->fresh()->status);
        $this->assertTrue(AuditLog::where('event', 'payment_amount_mismatch')->exists());
    }

    public function test_customer_cannot_read_cancel_or_pay_another_customers_order(): void
    {
        $owner = $this->customer();
        $attacker = $this->customer();
        $order = $this->order($owner, ['status' => 'pending', 'grand_total' => '500.00']);

        Sanctum::actingAs($attacker, ['*']);

        $this->getJson('/api/orders/'.$order->id)->assertNotFound();
        $this->postJson('/api/orders/'.$order->id.'/cancel')->assertNotFound();
        $this->postJson('/api/payments/'.$order->id.'/confirm', ['gateway' => 'sandbox'])->assertNotFound();
        $this->postJson('/api/payments/'.$order->id.'/verify')->assertNotFound();
    }

    public function test_mass_assignment_and_role_escalation_fields_are_rejected(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Mallory',
            'email' => 'mallory@example.test',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'role' => 'admin',
            'is_admin' => true,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'mallory@example.test']);

        $staffRole = Role::firstOrCreate(['slug' => 'staff'], ['name' => 'Staff']);
        $staff = $this->customer();
        $staff->roles()->syncWithoutDetaching([$staffRole->id]);

        $this->actingAs($staff)->get('/admin/roles')->assertForbidden();
        $this->actingAs($staff)->get('/admin/settings')->assertForbidden();
        $this->actingAs($staff)->patch('/admin/users/'.$staff->id, [
            'name' => 'Escalated',
            'email' => $staff->email,
        ])->assertForbidden();
    }

    public function test_weak_password_is_rejected_and_strong_password_uses_argon2id(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Weak User',
            'email' => 'weak@example.test',
            'password' => 'short123',
            'password_confirmation' => 'short123',
        ])->assertStatus(422);

        config(['hashing.driver' => 'argon2id']);
        $this->postJson('/api/auth/register', [
            'name' => 'Strong User',
            'email' => 'strong@example.test',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertStatus(201);

        $user = User::where('email', 'strong@example.test')->firstOrFail();
        $this->assertStringStartsWith('$argon2id$', (string) $user->password);
        $this->assertTrue(Hash::check('StrongPass123', (string) $user->password));
    }

    public function test_account_locks_out_after_repeated_failed_logins_with_generic_errors(): void
    {
        $this->customer(['email' => 'victim@example.test', 'password' => Hash::make('CorrectPass123')]);

        for ($i = 0; $i < 5; $i++) {
            $resp = $this->postJson('/api/auth/login', [
                'email' => 'victim@example.test',
                'password' => 'WrongPass123',
            ]);
            $resp->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials.');
        }

        // Sixth attempt is locked out even with the real password.
        $this->postJson('/api/auth/login', [
            'email' => 'victim@example.test',
            'password' => 'CorrectPass123',
        ])->assertStatus(429);

        // Non-existent email returns the exact same generic error message.
        $this->postJson('/api/auth/login', [
            'email' => 'nobody@example.test',
            'password' => 'WrongPass123',
        ])->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_logout_revokes_all_user_tokens(): void
    {
        $user = $this->customer();
        $token1 = $user->createToken('phone')->plainTextToken;
        $user->createToken('laptop');

        $this->assertSame(2, $user->tokens()->count());

        $this->withToken($token1)->postJson('/api/auth/logout')->assertOk();

        $this->assertSame(0, $user->fresh()->tokens()->count());
    }

    public function test_malicious_file_uploads_are_rejected_and_real_image_is_reencoded(): void
    {
        Storage::fake('public');
        $service = new SecureUploadService;

        $fakePhp = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "pwned"; ?>');
        try {
            $service->storeImage($fakePhp);
            $this->fail('Expected PHP script disguised as .jpg to be rejected.');
        } catch (InvalidUploadException) {
            $this->assertTrue(true);
        }

        $svgXss = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        try {
            $service->storeImage($svgXss);
            $this->fail('Expected SVG upload to be rejected.');
        } catch (InvalidUploadException) {
            $this->assertTrue(true);
        }

        $validPng = UploadedFile::fake()->image('my_photo.png', 100, 100);
        $stored = $service->storeImage($validPng);

        $this->assertStringNotContainsString('my_photo', $stored['path']);
        $this->assertStringEndsWith('.png', $stored['path']);
        Storage::disk('public')->assertExists($stored['path']);
        Storage::disk('public')->assertExists('.htaccess');
    }

    public function test_security_headers_and_cors_allow_list_are_enforced(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy');
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringNotContainsString('127.0.0.1:5173', $csp);

        $adminResponse = $this->actingAs($this->admin())->get('/admin');
        $adminResponse->assertOk();
        $adminCsp = (string) $adminResponse->headers->get('Content-Security-Policy');
        $adminScriptPolicy = array_values(array_filter(
            explode(';', $adminCsp),
            fn ($directive) => str_starts_with(trim($directive), 'script-src '),
        ))[0] ?? '';
        $this->assertStringContainsString('http://127.0.0.1:5173', $adminCsp);
        $this->assertStringContainsString('ws://127.0.0.1:5173', $adminCsp);
        $adminFontPolicy = array_values(array_filter(
            explode(';', $adminCsp),
            fn ($directive) => str_starts_with(trim($directive), 'font-src '),
        ))[0] ?? '';
        $this->assertStringContainsString('http://127.0.0.1:5173', $adminFontPolicy);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $adminScriptPolicy);
        $this->assertStringNotContainsString("'unsafe-inline'", $adminScriptPolicy);
        $this->assertStringNotContainsString("'unsafe-eval'", $adminScriptPolicy);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $adminCsp);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $adminCsp);

        $this->assertNotContains('*', (array) config('cors.allowed_origins'));
        $corsResp = $this->getJson('/api/catalog/categories', ['Origin' => 'https://evil.attacker.test']);
        $this->assertNotSame('*', $corsResp->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('https://evil.attacker.test', $corsResp->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_webhook_unknown_gateway_returns_404_and_process_job_accepts_verified_payload(): void
    {
        $this->postJson('/api/webhooks/nonexistent', ['reference' => 'X'])->assertNotFound();

        $user = $this->customer();
        $product = $this->product(['price' => '500.00']);
        $variant = $this->variant($product, ['price' => '500.00']);
        $this->inventory($product, $variant, 4, ['reserved' => 1]);
        $order = $this->order($user, ['status' => 'pending', 'grand_total' => '500.00', 'currency' => 'ETB']);
        $this->orderItem($order, $product, $variant, 1);

        $job = new ProcessPaymentWebhook('sandbox', [
            'event' => 'payment.succeeded',
            'reference' => 'JOB-'.Str::upper(Str::random(6)),
            'order_id' => $order->id,
            'status' => 'captured',
            'amount' => '500.00',
            'currency' => 'ETB',
        ]);
        app()->call([$job, 'handle']);

        $this->assertSame(OrderStatus::Paid->value, (string) $order->fresh()->status);
    }
}
