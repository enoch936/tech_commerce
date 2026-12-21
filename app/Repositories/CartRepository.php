<?php

namespace App\Repositories;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CartRepository
{
    public function find(int $id): ?Cart
    {
        return Cart::query()->where('id', $id)->first();
    }

    public function findForUser(int $userId): ?Cart
    {
        return Cart::query()->where('user_id', $userId)->where('status', 'active')->latest()->first();
    }

    public function findBySession(string $sessionId): ?Cart
    {
        return Cart::query()->where('session_id', $sessionId)->where('status', 'active')->latest()->first();
    }

    public function create(array $data): Cart
    {
        return Cart::query()->create($data);
    }

    public function assignUser(Cart $cart, int $userId): Cart
    {
        $cart->update(['user_id' => $userId]);

        return $cart;
    }

    public function touch(Cart $cart): Cart
    {
        $cart->touch();

        return $cart;
    }

    public function updateTotals(Cart $cart, array $data): Cart
    {
        $cart->update($data);

        return $cart;
    }

    public function items(int $cartId): Collection
    {
        return CartItem::query()->where('cart_id', $cartId)->orderBy('id')->get();
    }

    public function findItem(int $cartId, int $itemId): ?CartItem
    {
        return CartItem::query()->where('cart_id', $cartId)->where('id', $itemId)->first();
    }

    public function findItemForProduct(int $cartId, int $productId, ?int $variantId): ?CartItem
    {
        return CartItem::query()
            ->where('cart_id', $cartId)
            ->where('product_id', $productId)
            ->when(
                $variantId !== null,
                fn (Builder $q): Builder => $q->where('product_variant_id', $variantId),
                fn (Builder $q): Builder => $q->whereNull('product_variant_id'),
            )
            ->first();
    }

    public function addItem(array $data): CartItem
    {
        return CartItem::query()->create($data);
    }

    public function updateItem(CartItem $item, array $data): CartItem
    {
        $item->update($data);

        return $item;
    }

    public function deleteItem(CartItem $item): bool
    {
        return (bool) $item->delete();
    }

    public function clearItems(int $cartId): int
    {
        return CartItem::query()->where('cart_id', $cartId)->delete();
    }

    /** @return Collection<int, Cart> */
    public function expiredCarts(int $minutes): Collection
    {
        return Cart::query()
            ->where('status', 'active')
            ->where(function (Builder $q) use ($minutes): void {
                $q->where('expires_at', '<=', now())
                    ->orWhere('updated_at', '<=', now()->subMinutes($minutes));
            })
            ->get();
    }

    public function deleteCart(Cart $cart): bool
    {
        $this->clearItems((int) data_get($cart, 'id', 0));

        return (bool) $cart->delete();
    }
}
