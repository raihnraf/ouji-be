<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\InventoryMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Batch;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Collection;

class BatchAllocationService
{
    public function __construct(
        private readonly InventoryMovementService $inventoryMovementService,
    ) {}

    public function allocate(Product $product, OrderItem $orderItem, int $quantity): Collection
    {
        $this->markExpiredBatches($product->id);

        $candidateBatches = Batch::query()
            ->where('product_id', $product->id)
            ->notExpired()
            ->hasAvailableQty()
            ->lockForUpdate()
            ->orderBy('expiry_date')
            ->orderBy('production_date')
            ->orderBy('id')
            ->get();

        if ($candidateBatches->isEmpty()) {
            return collect();
        }

        $allocatableStock = (int) $candidateBatches->sum('available_qty');

        if ($allocatableStock < $quantity) {
            throw new InsufficientStockException($product->sku, $quantity, $allocatableStock);
        }

        $remaining = $quantity;
        $allocations = collect();

        foreach ($candidateBatches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $allocatedQty = min($remaining, (int) $batch->available_qty);

            if ($allocatedQty <= 0) {
                continue;
            }

            $beforeBatchStock = (int) $batch->available_qty;
            $afterBatchStock = $beforeBatchStock - $allocatedQty;

            $batch->forceFill([
                'available_qty' => $afterBatchStock,
                'status' => $afterBatchStock > 0
                    ? BatchStatus::Active->value
                    : BatchStatus::Depleted->value,
            ])->save();

            $allocation = $orderItem->batchAllocations()->create([
                'batch_id' => $batch->id,
                'allocated_qty' => $allocatedQty,
            ]);

            $this->inventoryMovementService->log(
                productId: $product->id,
                referenceType: 'order_item',
                referenceId: $orderItem->id,
                movementType: InventoryMovementType::OrderDeduction,
                qty: -1 * $allocatedQty,
                beforeStock: $beforeBatchStock,
                afterStock: $afterBatchStock,
                notes: 'Batch stock allocated during order processing.',
                batchId: $batch->id,
            );

            $allocations->push($allocation);

            $remaining -= $allocatedQty;
        }

        return $allocations;
    }

    private function markExpiredBatches(int $productId): void
    {
        Batch::query()
            ->where('product_id', $productId)
            ->expired()
            ->where('status', '!=', BatchStatus::Expired->value)
            ->update(['status' => BatchStatus::Expired->value]);
    }
}
