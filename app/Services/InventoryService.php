<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Inventory;
use App\Repositories\InventoryRepository;

class InventoryService
{
    public function __construct(private readonly InventoryRepository $inventory)
    {
    }

    public function available(int $productId, ?int $variantId = null): int
    {
        $inventory = $variantId !== null
            ? $this->inventory->findForVariant($variantId)
            : $this->inventory->findForProduct($productId);

        if ($inventory) {
            return max(0, (int) data_get($inventory, 'quantity', 0));
        }

        return $this->inventory->available($productId, $variantId);
    }

    public function assertAvailable(int $productId, ?int $variantId, int $quantity): void
    {
        $available = $this->available($productId, $variantId);

        if ($available < $quantity) {
            throw new InsufficientStockException('Insufficient stock for one or more items.', [[
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'requested' => $quantity,
                'available' => $available,
            ]]);
        }
    }

    public function reserve(int $productId, ?int $variantId, int $quantity, string $reference): void
    {
        $inventory = $this->locked($productId, $variantId);
        $before = $inventory ? (int) data_get($inventory, 'quantity', 0) : 0;
        $reserved = $inventory ? (int) data_get($inventory, 'reserved', 0) : 0;
        $available = $inventory ? $before : $this->inventory->available($productId, $variantId);

        if ($available < $quantity) {
            throw new InsufficientStockException('Insufficient stock for one or more items.', [[
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'requested' => $quantity,
                'available' => $available,
            ]]);
        }

        if ($inventory) {
            $inventory->update([
                'quantity' => $before - $quantity,
                'reserved' => $reserved + $quantity,
            ]);
        }

        $this->record($inventory, $productId, $variantId, 'reservation', $quantity, $reference, $before, $before - $quantity);
    }

    public function release(int $productId, ?int $variantId, int $quantity, string $reference): void
    {
        $inventory = $this->locked($productId, $variantId);
        $before = $inventory ? (int) data_get($inventory, 'quantity', 0) : 0;
        $after = $before;

        if ($inventory) {
            $reserved = (int) data_get($inventory, 'reserved', 0);
            $release = min($quantity, $reserved);
            $after = $before + $release;
            $inventory->update([
                'quantity' => $after,
                'reserved' => max(0, $reserved - $release),
            ]);
        }

        $this->record($inventory, $productId, $variantId, 'release', $quantity, $reference, $before, $after);
    }

    public function capture(int $productId, ?int $variantId, int $quantity, string $reference): void
    {
        $inventory = $this->locked($productId, $variantId);
        $before = $inventory ? (int) data_get($inventory, 'quantity', 0) : 0;

        if ($inventory) {
            $reserved = (int) data_get($inventory, 'reserved', 0);
            $inventory->update([
                'reserved' => max(0, $reserved - $quantity),
            ]);
        }

        $this->record($inventory, $productId, $variantId, 'sale', $quantity, $reference, $before, $before);
    }

    public function restock(int $productId, ?int $variantId, int $quantity, string $reference): void
    {
        $inventory = $this->locked($productId, $variantId);
        $before = $inventory ? (int) data_get($inventory, 'quantity', 0) : 0;
        $after = $before + $quantity;

        if ($inventory) {
            $inventory->update(['quantity' => $after]);
        }

        $this->record($inventory, $productId, $variantId, 'restock', $quantity, $reference, $before, $after);
    }

    private function locked(int $productId, ?int $variantId): ?Inventory
    {
        return $variantId !== null
            ? $this->inventory->lockForVariant($variantId)
            : $this->inventory->lockForProduct($productId);
    }

    private function record(
        ?Inventory $inventory,
        int $productId,
        ?int $variantId,
        string $type,
        int $quantity,
        string $reference,
        int $before,
        int $after,
    ): void {
        if (! $inventory) {
            return;
        }

        $this->inventory->move([
            'inventory_id' => data_get($inventory, 'id'),
            'user_id' => null,
            'type' => $type,
            'quantity' => $quantity,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'reference_type' => 'order',
            'reference_id' => null,
            'note' => $reference,
            'meta' => ['reference' => $reference],
        ]);
    }
}