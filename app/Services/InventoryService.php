<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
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

            $movement = InventoryMovement::query()->create([
                'product_id' => $product->id,
                'reference_type' => 'inventory',
                'reference_id' => $inventory->id,
                'movement_type' => InventoryMovementType::Adjustment->value,
                'qty' => $availableStock - $beforeStock,
                'before_stock' => $beforeStock,
                'after_stock' => $availableStock,
                'notes' => $notes,
            ]);

            $this->marketplaceSyncService->dispatchProductSync($product->fresh(['inventory', 'channelStocks']));

            return [
                'inventory' => $inventory->refresh(),
                'movement' => $movement->refresh(),
            ];
        });

        $this->reportCacheService->invalidate();

        return $result;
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

            $movement = InventoryMovement::query()->create([
                'product_id' => $product->id,
                'reference_type' => 'inventory',
                'reference_id' => $inventory->id,
                'movement_type' => $type->value,
                'qty' => $quantity,
                'before_stock' => $beforeStock,
                'after_stock' => $afterStock,
                'notes' => $notes,
            ]);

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
