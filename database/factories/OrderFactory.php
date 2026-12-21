<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 20, 2000);
        $shipping = fake()->randomFloat(2, 0, 30);
        $tax = round($subtotal * 0.15, 2);

        return [
            'order_number' => 'ORD-'.strtoupper(fake()->unique()->bothify('######???')),
            'user_id' => User::factory(),
            'cart_id' => null,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'fulfillment_status' => 'unfulfilled',
            'currency' => 'ETB',
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'tax_total' => $tax,
            'shipping_total' => $shipping,
            'grand_total' => round($subtotal + $tax + $shipping, 2),
            'coupon_code' => null,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => fake()->numerify('09########'),
            'billing_address_id' => null,
            'shipping_address_id' => null,
            'billing_address_snapshot' => null,
            'shipping_address_snapshot' => null,
            'notes' => null,
            'placed_at' => now(),
            'paid_at' => null,
            'cancelled_at' => null,
        ];
    }
}
