<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Cart;
use App\Repositories\CartRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    public function __construct(
        private readonly CartRepository $cart,
        private readonly CatalogService $catalog,
        private readonly InventoryService $inventory,
    ) {}

    public function cartData(?int $userId, ?string &$sessionId): array
    {
        $cart = $this->cartModel($userId, $sessionId, false);

        if (! $cart) {
            return $this->present([], null, $sessionId);
        }

        return $this->present($this->linesForCart($cart), $cart, $sessionId);
    }

    public function cartModel(?int $userId, ?string &$sessionId, bool $create): ?Cart
    {
        $cart = $userId !== null ? $this->cart->findForUser($userId) : null;

        if (! $cart && $sessionId !== null && $sessionId !== '') {
            $guestCart = $this->cart->findBySession($sessionId);

            if ($guestCart) {
                $cart = $userId !== null ? $this->cart->assignUser($guestCart, $userId) : $guestCart;
            }
        }

        if ($cart) {
            return $cart;
        }

        if (! $create) {
            return null;
        }

        if (! $sessionId) {
            $sessionId = (string) Str::uuid();
        }

        return $this->cart->create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'status' => 'active',
            'currency' => $this->catalog->currency(),
        ]);
    }

    public function linesForCart(Cart $cart): array
    {
        return $this->buildLines($this->cart->items((int) data_get($cart, 'id', 0)));
    }

    public function linesForPayload(array $items): array
    {
        return $this->buildLines($items);
    }

    public function addItem(?int $userId, ?string &$sessionId, array $data): array
    {
        $productId = (int) data_get($data, 'product_id', 0);
        $product = $this->catalog->productById($productId);

        if (! $product || ! data_get($product, 'is_active', false) || ! data_get($product, 'is_in_stock', false)) {
            throw new CheckoutException('This product is currently unavailable.', 422);
        }

        $variantId = data_get($data, 'product_variant_id') ? (int) data_get($data, 'product_variant_id') : null;
        $variant = null;

        if ($variantId !== null) {
            $variant = $this->catalog->productVariant($variantId);

            if (! $variant || (int) data_get($variant, 'product_id', 0) !== $productId) {
                throw new CheckoutException('The selected variant does not belong to this product.');
            }
        } else {
            $variants = collect($product['variants'] ?? []);
            if ($variants->isNotEmpty()) {
                $default = $variants->firstWhere('stock', fn ($s) => (int) $s > 0) ?? $variants->first();
                $variantId = (int) data_get($default, 'id', 0) ?: null;
                $variant = $variantId ? $this->catalog->productVariant($variantId) : null;
            }
        }

        $cart = $this->cartModel($userId, $sessionId, true);
        $quantity = max(1, min(99, (int) data_get($data, 'quantity', 1)));
        $existing = $this->cart->findItemForProduct((int) data_get($cart, 'id', 0), $productId, $variantId);
        $target = $existing ? (int) data_get($existing, 'quantity', 0) + $quantity : $quantity;

        $this->inventory->assertAvailable($productId, $variantId, $target);

        $unitPrice = $variant
            ? round((float) (data_get($variant, 'price') ?: data_get($product, 'price', 0)), 2)
            : round((float) data_get($product, 'price', 0), 2);
        $currency = data_get($product, 'currency') ?: $this->catalog->currency();

        if ($existing) {
            $this->cart->updateItem($existing, [
                'quantity' => $target,
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $target, 2),
                'currency' => $currency,
            ]);
        } else {
            $this->cart->addItem([
                'cart_id' => data_get($cart, 'id'),
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'quantity' => $target,
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $target, 2),
                'currency' => $currency,
                'product_snapshot' => [
                    'name' => data_get($product, 'name'),
                    'sku' => data_get($product, 'sku'),
                    'slug' => data_get($product, 'slug'),
                ],
            ]);
        }

        $this->cart->touch($cart);

        return $this->present($this->linesForCart($cart), $cart, $sessionId);
    }

    public function updateItem(?int $userId, ?string &$sessionId, int $cartItemId, array $data): array
    {
        $cart = $this->cartModel($userId, $sessionId, false);

        if (! $cart) {
            throw new CheckoutException('Cart not found.');
        }

        $item = $this->cart->findItem((int) data_get($cart, 'id', 0), $cartItemId);

        if (! $item) {
            throw new CheckoutException('Cart item not found.');
        }

        $quantity = max(1, min(99, (int) data_get($data, 'quantity', 1)));
        $variantId = data_get($item, 'product_variant_id') ? (int) data_get($item, 'product_variant_id') : null;

        $this->inventory->assertAvailable((int) data_get($item, 'product_id', 0), $variantId, $quantity);

        $this->cart->updateItem($item, [
            'quantity' => $quantity,
            'unit_price' => (float) data_get($item, 'unit_price', 0),
            'line_total' => round((float) data_get($item, 'unit_price', 0) * $quantity, 2),
        ]);
        $this->cart->touch($cart);

        return $this->present($this->linesForCart($cart), $cart, $sessionId);
    }

    public function mergeGuestCartIntoUser(int $userId, ?string $guestToken): void
    {
        if ($guestToken === null || trim($guestToken) === '') {
            return;
        }

        DB::transaction(function () use ($userId, $guestToken): void {
            $guestCart = $this->cart->findBySession($guestToken);

            if (! $guestCart || data_get($guestCart, 'user_id') !== null) {
                return;
            }

            $userCart = $this->cart->findForUser($userId);

            if (! $userCart) {
                $this->cart->assignUser($guestCart, $userId);

                return;
            }

            if ((int) data_get($userCart, 'id', 0) === (int) data_get($guestCart, 'id', 0)) {
                return;
            }

            foreach ($this->cart->items((int) data_get($guestCart, 'id', 0)) as $guestItem) {
                $productId = (int) data_get($guestItem, 'product_id', 0);
                $variantId = data_get($guestItem, 'product_variant_id') ? (int) data_get($guestItem, 'product_variant_id') : null;
                $product = $this->catalog->productById($productId);

                if (! $product || ! data_get($product, 'is_active', false) || ! data_get($product, 'is_in_stock', false)) {
                    continue;
                }

                $variant = null;
                if ($variantId !== null) {
                    $variant = $this->catalog->productVariant($variantId);
                    if (! $variant || (int) data_get($variant, 'product_id', 0) !== $productId) {
                        continue;
                    }
                }

                $available = $this->inventory->available($productId, $variantId);
                if ($available < 1) {
                    continue;
                }

                $existing = $this->cart->findItemForProduct((int) data_get($userCart, 'id', 0), $productId, $variantId);
                $requested = ($existing ? (int) data_get($existing, 'quantity', 0) : 0) + (int) data_get($guestItem, 'quantity', 0);
                $target = max(1, min(99, $available, $requested));
                $unitPrice = $variant
                    ? round((float) (data_get($variant, 'price') ?: data_get($product, 'price', 0)), 2)
                    : round((float) data_get($product, 'price', 0), 2);
                $currency = data_get($product, 'currency') ?: $this->catalog->currency();

                if ($existing) {
                    $this->cart->updateItem($existing, [
                        'quantity' => $target,
                        'unit_price' => $unitPrice,
                        'line_total' => round($unitPrice * $target, 2),
                        'currency' => $currency,
                    ]);
                } else {
                    $this->cart->addItem([
                        'cart_id' => data_get($userCart, 'id'),
                        'product_id' => $productId,
                        'product_variant_id' => $variantId,
                        'quantity' => $target,
                        'unit_price' => $unitPrice,
                        'line_total' => round($unitPrice * $target, 2),
                        'currency' => $currency,
                        'product_snapshot' => [
                            'name' => data_get($product, 'name'),
                            'sku' => data_get($product, 'sku'),
                            'slug' => data_get($product, 'slug'),
                        ],
                    ]);
                }
            }

            $this->cart->deleteCart($guestCart);
            $this->cart->touch($userCart);
        });
    }

    public function removeItem(?int $userId, ?string &$sessionId, int $cartItemId): array
    {
        $cart = $this->cartModel($userId, $sessionId, false);

        if (! $cart) {
            throw new CheckoutException('Cart not found.');
        }

        $item = $this->cart->findItem((int) data_get($cart, 'id', 0), $cartItemId);

        if (! $item) {
            throw new CheckoutException('Cart item not found.');
        }

        $this->cart->deleteItem($item);
        $this->cart->touch($cart);

        return $this->present($this->linesForCart($cart), $cart, $sessionId);
    }

    private function buildLines(iterable $items): array
    {
        $lines = [];

        foreach ($items as $item) {
            $productId = (int) data_get($item, 'product_id', 0);
            $product = $this->catalog->productById($productId);

            if (! $product || ! data_get($product, 'is_active', false) || ! data_get($product, 'is_in_stock', false)) {
                continue;
            }

            $variantId = data_get($item, 'product_variant_id') ? (int) data_get($item, 'product_variant_id') : null;
            $variant = null;

            if ($variantId !== null) {
                $variant = $this->catalog->productVariant($variantId);

                if (! $variant || (int) data_get($variant, 'product_id', 0) !== $productId) {
                    continue;
                }
            }

            $quantity = max(1, (int) data_get($item, 'quantity', 1));
            $unitPrice = $variant
                ? round((float) (data_get($variant, 'price') ?: data_get($product, 'price', 0)), 2)
                : round((float) data_get($product, 'price', 0), 2);

            $lines[] = [
                'id' => data_get($item, 'id'),
                'product_id' => $productId,
                'product_name' => data_get($product, 'name', ''),
                'product_slug' => data_get($product, 'slug', ''),
                'image' => data_get($product, 'primary_image_url'),
                'product_variant_id' => $variantId,
                'variant_name' => $variant ? data_get($variant, 'name') : null,
                'sku' => $variant ? data_get($variant, 'sku') : data_get($product, 'sku'),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $quantity, 2),
                'available' => $this->inventory->available($productId, $variantId),
                'currency' => data_get($product, 'currency') ?: $this->catalog->currency(),
            ];
        }

        return $lines;
    }

    private function present(array $lines, ?Cart $cart, ?string $sessionId): array
    {
        $subtotal = round((float) array_sum(array_column($lines, 'line_total')), 2);
        $taxRate = max(0.0, $this->catalog->floatSetting('store.tax_rate'));
        $tax = round($subtotal * $taxRate / 100, 2);
        $currency = $cart ? (string) (data_get($cart, 'currency') ?: $this->catalog->currency()) : $this->catalog->currency();

        $totals = [
            'subtotal' => $subtotal,
            'discount_total' => 0.0,
            'tax_total' => $tax,
            'shipping_total' => 0.0,
            'grand_total' => round($subtotal + $tax, 2),
            'currency' => $currency,
        ];

        if ($cart && $lines !== []) {
            $this->cart->updateTotals($cart, $totals);
        }

        return [
            'id' => $cart ? (int) data_get($cart, 'id', 0) : null,
            'guest_token' => $sessionId,
            'item_count' => (int) array_sum(array_column($lines, 'quantity')),
            'subtotal' => $subtotal,
            'discount' => 0.0,
            'tax' => $tax,
            'shipping' => 0.0,
            'total' => $totals['grand_total'],
            'currency' => $currency,
            'items' => $lines,
        ];
    }
}
