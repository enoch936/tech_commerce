<?php

namespace Tests\Concerns;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait CreatesCommerceData
{
    protected function columns(Model $model, array $attributes): array
    {
        $values = [];

        foreach ($attributes as $key => $value) {
            if (Schema::hasColumn($model->getTable(), $key)) {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    protected function value(Model $model, array $candidates, mixed $default = null): mixed
    {
        $attributes = $model->getAttributes();

        foreach ($candidates as $key) {
            if (array_key_exists($key, $attributes)) {
                return $attributes[$key];
            }
        }

        return $default;
    }

    protected function customer(array $attributes = []): User
    {
        $user = new User();
        $user->fill($this->columns($user, array_merge([
            'name' => 'Test Customer '.Str::random(5),
            'email' => 'customer-'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'password123',
            'is_active' => true,
        ], $attributes)));
        $user->save();

        return $user;
    }

    protected function admin(): User
    {
        $user = $this->customer(['name' => 'Test Admin '.Str::random(5)]);
        $role = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator']);
        $permission = Permission::firstOrCreate([
            'slug' => 'admin.access',
        ], [
            'name' => 'Admin access',
            'group' => 'system',
        ]);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }

    protected function category(array $attributes = []): Category
    {
        $category = new Category();
        $category->fill($this->columns($category, array_merge([
            'name' => 'Laptops '.Str::random(4),
            'slug' => 'laptops-'.Str::lower(Str::random(8)),
            'is_active' => true,
        ], $attributes)));
        $category->save();

        return $category;
    }

    protected function product(array $attributes = []): Product
    {
        $product = new Product();
        $product->fill($this->columns($product, array_merge([
            'category_id' => $this->category()->id,
            'name' => 'Test Product '.Str::random(5),
            'slug' => 'test-product-'.Str::lower(Str::random(8)),
            'sku' => 'PRD-'.Str::upper(Str::random(8)),
            'price' => '500.00',
            'currency' => 'ETB',
            'is_active' => true,
            'is_in_stock' => true,
            'stock_quantity' => 10,
        ], $attributes)));
        $product->save();

        return $product;
    }

    protected function variant(Product $product, array $attributes = []): ProductVariant
    {
        $variant = new ProductVariant();
        $variant->fill($this->columns($variant, array_merge([
            'product_id' => $product->id,
            'name' => 'Default',
            'sku' => 'VAR-'.Str::upper(Str::random(8)),
            'price' => $product->price,
            'currency' => 'ETB',
            'stock_quantity' => 10,
            'is_active' => true,
        ], $attributes)));
        $variant->save();

        return $variant;
    }

    protected function inventory(
        Product $product,
        ?ProductVariant $variant = null,
        int $quantity = 10,
        array $attributes = []
    ): Inventory {
        $reserved = (int) ($attributes['reserved'] ?? $attributes['reserved_quantity'] ?? 0);
        $inventory = new Inventory();
        $inventory->fill($this->columns($inventory, array_merge([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'sku' => $variant?->sku ?? $product->sku,
            'quantity' => $quantity,
            'reserved' => $reserved,
            'reserved_quantity' => $reserved,
            'manage_stock' => true,
            'allow_backorder' => false,
        ], $attributes)));
        $inventory->save();

        return $inventory;
    }

    protected function cart(?User $user = null, array $attributes = []): Cart
    {
        $token = 'cart-'.Str::lower(Str::random(16));
        $cart = new Cart();
        $cart->fill($this->columns($cart, array_merge([
            'user_id' => $user?->id,
            'session_id' => $user ? null : $token,
            'guest_token' => $user ? null : $token,
            'status' => 'active',
            'currency' => 'ETB',
        ], $attributes)));
        $cart->save();

        return $cart;
    }

    protected function cartItem(
        Cart $cart,
        Product $product,
        ?ProductVariant $variant = null,
        int $quantity = 1,
        ?string $unitPrice = null
    ): CartItem {
        $price = $unitPrice ?? (string) ($variant?->price ?? $product->price);
        $item = new CartItem();
        $item->fill($this->columns($item, [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity' => $quantity,
            'unit_price' => $price,
            'price' => $price,
            'line_total' => number_format((float) $price * $quantity, 2, '.', ''),
            'total' => number_format((float) $price * $quantity, 2, '.', ''),
            'currency' => 'ETB',
            'product_snapshot' => ['name' => $product->name],
        ]));
        $item->save();

        return $item;
    }

    protected function order(User $user, array $attributes = []): Order
    {
        $order = new Order();
        $order->fill($this->columns($order, array_merge([
            'order_number' => 'ET-'.Str::upper(Str::random(10)),
            'user_id' => $user->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'currency' => 'ETB',
            'subtotal' => '500.00',
            'grand_total' => '500.00',
            'total' => '500.00',
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'name' => $user->name,
            'email' => $user->email,
        ], $attributes)));
        $order->save();

        return $order;
    }

    protected function orderItem(Order $order, Product $product, ?ProductVariant $variant = null, int $quantity = 1): OrderItem
    {
        $price = (string) ($variant?->price ?? $product->price);
        $item = new OrderItem();
        $item->fill($this->columns($item, [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'product_name' => $product->name,
            'name' => $product->name,
            'sku' => $variant?->sku ?? $product->sku,
            'quantity' => $quantity,
            'unit_price' => $price,
            'price' => $price,
            'line_total' => number_format((float) $price * $quantity, 2, '.', ''),
            'total' => number_format((float) $price * $quantity, 2, '.', ''),
            'currency' => 'ETB',
        ]));
        $item->save();

        return $item;
    }

    protected function payment(Order $order, array $attributes = []): Payment
    {
        $reference = (string) ($attributes['gateway_reference'] ?? $attributes['reference'] ?? 'REF-'.Str::upper(Str::random(8)));
        $payment = new Payment();
        $payment->fill($this->columns($payment, array_merge([
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'payment_number' => 'PAY-'.Str::upper(Str::random(10)),
            'provider' => 'sandbox',
            'payment_gateway' => 'sandbox',
            'gateway' => 'sandbox',
            'method' => 'sandbox',
            'status' => 'pending',
            'amount' => '500.00',
            'currency' => 'ETB',
            'gateway_reference' => $reference,
            'reference' => $reference,
        ], $attributes)));
        $payment->save();

        return $payment;
    }

    protected function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Buyer',
            'email' => 'buyer@example.test',
            'phone' => '0910000000',
            'address' => 'Bole Road, Addis Ababa',
            'city' => 'Addis Ababa',
            'shipping_method' => 'standard',
            'payment_method' => 'sandbox',
        ], $overrides);
    }

    protected function idempotencyHeaders(string $key): array
    {
        return [
            'Idempotency-Key' => $key,
            'X-Idempotency-Key' => $key,
        ];
    }

    protected function webhookSecret(): string
    {
        $candidates = [
            config('services.payments.gateways.sandbox.webhook_secret'),
            config('services.payments.gateways.telebirr.webhook_secret'),
            config('services.payments.webhook_secret'),
            config('services.payment.webhook_secret'),
            config('services.webhooks.secret'),
            config('payments.webhook_secret'),
            env('SANDBOX_WEBHOOK_SECRET'),
            env('TELEBIRR_WEBHOOK_SECRET'),
            env('PAYMENT_WEBHOOK_SECRET'),
        ];

        foreach ($candidates as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return 'test-webhook-secret';
    }

    protected function webhookHeaders(string $eventId, string $body, string $secret): array
    {
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Payment-Timestamp' => $timestamp,
            'X-Gateway-Timestamp' => $timestamp,
            'X-Timestamp' => $timestamp,
            'X-Payment-Signature' => 'sha256='.$signature,
            'X-Signature' => 'sha256='.$signature,
            'X-Gateway-Signature' => 'sha256='.$signature,
            'X-Webhook-Signature' => $signature,
            'X-Gateway-Event-Id' => $eventId,
            'X-Event-Id' => $eventId,
        ];
    }

    protected function serverHeaders(array $headers): array
    {
        $server = [];

        foreach ($headers as $name => $value) {
            $key = strtoupper(str_replace('-', '_', $name));

            if (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $server[$key] = $value;
            } else {
                $server['HTTP_'.$key] = $value;
            }
        }

        return $server;
    }

    protected function assertCheckoutRejected($response): void
    {
        $this->assertContains($response->status(), [400, 409, 422]);
    }
}
