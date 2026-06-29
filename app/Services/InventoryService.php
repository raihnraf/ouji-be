<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(
        private readonly MarketplaceSyncService $marketplaceSyncService,
        private readonly ReportCacheService $reportCacheService,
        private readonly InventoryMovementService $inventoryMovementService,
    ) {}

    public function restock(Product $product, int $quantity, ?string $notes = null): array
    {
        $this->ensureProductHasNoBatches($product);

        return $this->mutate($product, InventoryMovementType::Restock, $quantity, $notes);
    }

    public function adjust(Product $product, int $availableStock, ?string $notes = null): array
    {
        $this->ensureProductHasNoBatches($product);

        $result = DB::transaction(function () use ($product, $availableStock, $notes): array {
            $inventory = Inventory::query()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $beforeStock = (int) $inventory->available_stock;

            if ($beforeStock === $availableStock) {
                throw ValidationException::withMessages([
                    'available_stock' => ['Adjusted stock must be different from the current available stock.'],
                ]);
            }

            $inventory->forceFill([
                'available_stock' => $availableStock,
                'last_adjusted_at' => now(),
            ])->save();

            $movement = $this->inventoryMovementService->log(
                productId: $product->id,
                referenceType: 'inventory',
                referenceId: $inventory->id,
                movementType: InventoryMovementType::Adjustment,
                qty: $availableStock - $beforeStock,
                beforeStock: $beforeStock,
                afterStock: $availableStock,
                notes: $notes
            );

            $this->marketplaceSyncService->dispatchProductSync($product->fresh(['inventory', 'channelStocks']));

            return [
                'inventory' => $inventory->refresh(),
                'movement' => $movement->refresh(),
            ];
        });

        $this->reportCacheService->invalidate();

        return $result;
    }

    public function reserve(Product $product, int $quantity): Inventory
    {
        $this->ensureProductHasNoBatches($product);

        $inventory = DB::transaction(function () use ($product, $quantity): Inventory {
            $inventory = Inventory::query()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $inventory->available_stock < $quantity) {
                throw new InsufficientStockException($product->sku, $quantity, (int) $inventory->available_stock);
            }

            $inventory->forceFill([
                'available_stock' => (int) $inventory->available_stock - $quantity,
                'reserved_stock' => (int) $inventory->reserved_stock + $quantity,
                'last_adjusted_at' => now(),
            ])->save();

            $this->marketplaceSyncService->dispatchProductSync($product->fresh(['inventory', 'channelStocks']));

            return $inventory;
        });

        $this->reportCacheService->invalidate();

        return $inventory->refresh();
    }

    public function release(Product $product, int $quantity, bool $consume = false): Inventory
    {
        $inventory = DB::transaction(function () use ($product, $quantity, $consume): Inventory {
            $inventory = Inventory::query()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $releaseQty = min($quantity, (int) $inventory->reserved_stock);

            $update = [
                'reserved_stock' => (int) $inventory->reserved_stock - $releaseQty,
                'last_adjusted_at' => now(),
            ];

            if (! $consume) {
                $update['available_stock'] = (int) $inventory->available_stock + $releaseQty;
            }

            $inventory->forceFill($update)->save();

            if (! $consume) {
                $this->marketplaceSyncService->dispatchProductSync($product->fresh(['inventory', 'channelStocks']));
            }

            return $inventory;
        });

        $this->reportCacheService->invalidate();

        return $inventory->refresh();
    }

    private function mutate(Product $product, InventoryMovementType $type, int $quantity, ?string $notes = null): array
    {
        $result = DB::transaction(function () use ($product, $type, $quantity, $notes): array {
            $inventory = Inventory::query()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $beforeStock = (int) $inventory->available_stock;
            $afterStock = $beforeStock + $quantity;

            $inventory->forceFill([
                'available_stock' => $afterStock,
                'last_adjusted_at' => now(),
            ])->save();

            $movement = $this->inventoryMovementService->log(
                productId: $product->id,
                referenceType: 'inventory',
                referenceId: $inventory->id,
                movementType: $type,
                qty: $quantity,
                beforeStock: $beforeStock,
                afterStock: $afterStock,
                notes: $notes
            );

            $this->marketplaceSyncService->dispatchProductSync($product->fresh(['inventory', 'channelStocks']));

            return [
                'inventory' => $inventory->refresh(),
                'movement' => $movement->refresh(),
            ];
        });

        $this->reportCacheService->invalidate();

        return $result;
    }

    private function ensureProductHasNoBatches(Product $product): void
    {
        if ($product->batches()->exists()) {
            throw ValidationException::withMessages([
                'product' => ['Inventory mutations must go through batch management once batches exist for this product.'],
            ]);
        }
    }
}
