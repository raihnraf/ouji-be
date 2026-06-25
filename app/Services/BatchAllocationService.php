<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Batch;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Collection;

class BatchAllocationService
{
    public function allocate(Product $product, OrderItem $orderItem, int $quantity): Collection
    {
        $this->markExpiredBatches($product->id);

        $candidateBatches = Batch::query()
            ->where('product_id', $product->id)
            ->whereDate('expiry_date', '>=', today())
            ->where('available_qty', '>', 0)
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

            $batch->forceFill([
                'available_qty' => (int) $batch->available_qty - $allocatedQty,
                'status' => ((int) $batch->available_qty - $allocatedQty) > 0
                    ? BatchStatus::Active->value
                    : BatchStatus::Depleted->value,
            ])->save();

            $allocations->push($orderItem->batchAllocations()->create([
                'batch_id' => $batch->id,
                'allocated_qty' => $allocatedQty,
            ]));

            $remaining -= $allocatedQty;
        }

        return $allocations;
    }

    private function markExpiredBatches(int $productId): void
    {
        Batch::query()
            ->where('product_id', $productId)
            ->whereDate('expiry_date', '<', today())
            ->where('status', '!=', BatchStatus::Expired->value)
            ->update(['status' => BatchStatus::Expired->value]);
    }
}
