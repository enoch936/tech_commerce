<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Events\OrderPlaced;
use App\Exceptions\CheckoutException;
use App\Repositories\CartRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\DeliveryZoneRepository;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CatalogRepository $catalog,
        private readonly CatalogService $catalogService,
        private readonly DeliveryZoneRepository $deliveryZones,
        private readonly CartRepository $carts,
        private readonly OrderRepository $orders,
        private readonly InventoryService $inventory,
        private readonly OrderService $orderService,
    ) {}

    public function quote(?int $userId, ?string &$guestToken, array $data): array
    {
        $lines = $this->resolveLines($userId, $guestToken, $data);

        return $this->totals($lines, $data);
    }

    public function placeOrder(?int $userId, ?string &$guestToken, array $data): array
    {
        return DB::transaction(function () use ($userId, &$guestToken, $data): array {
            $lines = $this->resolveLines($userId, $guestToken, $data);
            $totals = $this->totals($lines, $data);

            if ($lines === []) {
                throw new CheckoutException('Your cart is empty.');
            }

            $cart = $this->cart->cartModel($userId, $guestToken, false);
            $orderNumber = $this->orderService->generateOrderNumber();

            foreach ($lines as $line) {
                $this->inventory->reserve(
                    (int) data_get($line, 'product_id', 0),
                    data_get($line, 'product_variant_id') ? (int) data_get($line, 'product_variant_id') : null,
                    (int) data_get($line, 'quantity', 0),
                    $orderNumber,
                );
            }

            $order = $this->orders->create([
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'cart_id' => $cart ? data_get($cart, 'id') : null,
                'status' => OrderStatus::Pending->value,
                'payment_status' => 'unpaid',
                'fulfillment_status' => 'unfulfilled',
                'currency' => $totals['currency'],
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount'],
                'tax_total' => $totals['tax'],
                'shipping_total' => $totals['shipping'],
                'grand_total' => $totals['total'],
                'coupon_code' => data_get($data, 'coupon_code'),
                'customer_name' => data_get($data, 'name'),
                'customer_email' => data_get($data, 'email'),
                'customer_phone' => data_get($data, 'phone'),
                'shipping_address_snapshot' => [
                    'address' => data_get($data, 'address'),
                    'city' => data_get($data, 'city'),
                ],
                'notes' => data_get($data, 'notes'),
                'placed_at' => now(),
            ]);

            foreach ($lines as $line) {
                $this->orders->addItem([
                    'order_id' => data_get($order, 'id'),
                    'product_id' => data_get($line, 'product_id'),
                    'product_variant_id' => data_get($line, 'product_variant_id'),
                    'product_name' => data_get($line, 'product_name'),
                    'sku' => data_get($line, 'sku'),
                    'unit_price' => data_get($line, 'unit_price'),
                    'quantity' => data_get($line, 'quantity'),
                    'discount_amount' => 0,
                    'line_total' => data_get($line, 'line_total'),
                    'currency' => data_get($line, 'currency') ?: $totals['currency'],
                    'product_snapshot' => [
                        'slug' => data_get($line, 'product_slug'),
                        'variant' => data_get($line, 'variant_name'),
                    ],
                ]);
            }

            $this->orders->addStatusHistory([
                'order_id' => data_get($order, 'id'),
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'note' => 'Order placed.',
            ]);

            event(new OrderPlaced($order));

            return $this->orderService->present($order);
        });
    }

    private function resolveLines(?int $userId, ?string &$guestToken, array $data): array
    {
        $cart = $this->cart->cartModel($userId, $guestToken, false);

        if ($cart) {
            return $this->cart->linesForCart($cart);
        }

        return $this->cart->linesForPayload((array) data_get($data, 'items', []));
    }

    private function totals(array $lines, array $data): array
    {
        $subtotal = round((float) array_sum(array_column($lines, 'line_total')), 2);
        $discount = $this->discount($subtotal, data_get($data, 'coupon_code'));
        $zone = $this->deliveryZones->forCity((string) data_get($data, 'city', ''));
        $shipping = $zone
            ? (float) data_get($zone, 'fee', 0)
            : $this->storeFloatSetting('store.shipping_fee');
        $freeShipping = $zone && data_get($zone, 'free_shipping_threshold') !== null
            ? (float) data_get($zone, 'free_shipping_threshold')
            : $this->storeFloatSetting('store.free_shipping_threshold');

        if ($freeShipping > 0 && $subtotal >= $freeShipping) {
            $shipping = 0.0;
        }

        $taxRate = $this->storeFloatSetting('store.tax_rate');
        $taxable = max(0.0, $subtotal - $discount);
        $tax = round($taxable * $taxRate / 100, 2);
        $total = round($taxable + $shipping + $tax, 2);

        return [
            'lines' => $lines,
            'item_count' => (int) array_sum(array_column($lines, 'quantity')),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'tax' => $tax,
            'total' => $total,
            'currency' => $this->catalogService->currency(),
        ];
    }

    private function storeFloatSetting(string $key): float
    {
        return max(0.0, $this->catalogService->floatSetting($key));
    }

    private function discount(float $subtotal, mixed $code): float
    {
        if (! is_string($code) || $code === '') {
            return 0.0;
        }

        $coupon = $this->catalog->findCoupon($code);

        if (! $coupon) {
            throw new CheckoutException('Invalid coupon code.', 422);
        }

        $minimum = (float) (data_get($coupon, 'min_order_amount') ?: data_get($coupon, 'minimum_order', 0));

        if ($minimum > 0 && $subtotal < $minimum) {
            return 0.0;
        }

        $type = strtolower((string) data_get($coupon, 'type', 'percent'));
        $value = (float) (data_get($coupon, 'value') ?: data_get($coupon, 'amount', 0));

        $discount = in_array($type, ['fixed', 'amount', 'flat'], true)
            ? $value
            : round($subtotal * $value / 100, 2);

        $maximum = data_get($coupon, 'max_discount_amount');

        if ($maximum !== null) {
            $discount = min($discount, (float) $maximum);
        }

        return round(min(max(0.0, $discount), $subtotal), 2);
    }
}
