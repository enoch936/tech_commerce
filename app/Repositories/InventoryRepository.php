<?php

namespace App\Repositories;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;

class InventoryRepository
{
    public function forProduct(int $productId): ?Inventory
    {
        return Inventory::query()->where('product_id', $productId)->whereNull('product_variant_id')->first();
    }

    public function forVariant(int $variantId): ?Inventory
    {
        return Inventory::query()->where('product_variant_id', $variantId)->first();
    }

    public function lockForProduct(int $productId): ?Inventory
    {
        return Inventory::query()->where('product_id', $productId)->whereNull('product_variant_id')->lockForUpdate()->first();
    }

    public function lockForVariant(int $variantId): ?Inventory
    {
        return Inventory::query()->where('product_variant_id', $variantId)->lockForUpdate()->first();
    }

    public function available(int $productId, ?int $variantId = null): int
    {
        $inventory = $variantId !== null ? $this->forVariant($variantId) : $this->forProduct($productId);

        if ($inventory) {
            return max(0, (int) data_get($inventory, 'quantity', 0) - (int) data_get($inventory, 'reserved', 0));
        }

        if ($variantId !== null) {
            return max(0, (int) (ProductVariant::query()->where('id', $variantId)->value('stock_quantity') ?? 0));
        }

        return max(0, (int) (Product::query()->where('id', $productId)->value('stock_quantity') ?? 0));
    }

    public function move(array $data): InventoryMovement
    {
        return InventoryMovement::query()->create($data);
    }
}
