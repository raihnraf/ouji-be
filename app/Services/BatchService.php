<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\InventoryMovementType;
use App\Models\Batch;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchService
{
    public function __construct(
        private readonly MarketplaceSyncService $marketplaceSyncService,
        private readonly ReportCacheService $reportCacheService,
    ) {}

    public function create(Product $product, array $attributes): Batch
    {
        $batch = DB::transaction(function () use ($product, $attributes): Batch {
            $availableQty = Arr::exists($attributes, 'available_qty')
                ? (int) $attributes['available_qty']
                : (int) $attributes['initial_qty'];

            $this->ensureValidQuantities((int) $attributes['initial_qty'], $availableQty);

            $batch = $product->batches()->create([
                ...$attributes,
                'available_qty' => $availableQty,
                'status' => $this->deriveStatus($attributes['expiry_date'], $availableQty)->value,
            ]);

            $this->syncInventoryToBatchTotal($product, $batch);

            return $batch->refresh();
        });

        $this->reportCacheService->invalidate();

        return $batch;
    }

    public function update(Product $product, Batch $batch, array $attributes): Batch
    {
        $updatedBatch = DB::transaction(function () use ($product, $batch, $attributes): Batch {
            $initialQty = (int) ($attributes['initial_qty'] ?? $batch->initial_qty);
            $availableQty = (int) ($attributes['available_qty'] ?? $batch->available_qty);
            $expiryDate = $attributes['expiry_date'] ?? $batch->expiry_date->toDateString();
            $productionDate = $attributes['production_date'] ?? $batch->production_date->toDateString();

            if (Carbon::parse($expiryDate)->lt(Carbon::parse($productionDate))) {
                throw ValidationException::withMessages([
                    'expiry_date' => ['Expiry date must be the same as or later than the production date.'],
                ]);
            }

            $this->ensureValidQuantities($initialQty, $availableQty);

            $batch->forceFill([
                ...$attributes,
                'status' => $this->deriveStatus($expiryDate, $availableQty)->value,
            ])->save();

            $this->syncInventoryToBatchTotal($product, $batch);

            return $batch->refresh();
        });

        $this->reportCacheService->invalidate();

        return $updatedBatch;
    }

    public function syncInventoryToBatchTotal(Product $product, Batch $referenceBatch): void
    {
        $this->markExpiredBatches($product->id);

        $inventory = Inventory::query()
            ->where('product_id', $product->id)
            ->lockForUpdate()
            ->firstOrFail();

        $beforeStock = (int) $inventory->available_stock;
        $afterStock = (int) Batch::query()
            ->where('product_id', $product->id)
            ->whereDate('expiry_date', '>=', today())
            ->sum('available_qty');

        $inventory->forceFill([
            'available_stock' => $afterStock,
            'last_adjusted_at' => now(),
        ])->save();

        if ($beforeStock !== $afterStock) {
            InventoryMovement::query()->create([
                'product_id' => $product->id,
                'batch_id' => $referenceBatch->id,
                'reference_type' => 'batch',
                'reference_id' => $referenceBatch->id,
                'movement_type' => InventoryMovementType::BatchSync->value,
                'qty' => $afterStock - $beforeStock,
                'before_stock' => $beforeStock,
                'after_stock' => $afterStock,
                'notes' => 'Inventory synchronized from batch stock totals.',
            ]);
        }

        $this->marketplaceSyncService->dispatchProductSync($product->fresh(['inventory', 'channelStocks']));
    }

    public function markExpiredBatches(int $productId): void
    {
        Batch::query()
            ->where('product_id', $productId)
            ->whereDate('expiry_date', '<', today())
            ->update(['status' => BatchStatus::Expired->value]);

        Batch::query()
            ->where('product_id', $productId)
            ->whereDate('expiry_date', '>=', today())
            ->where('available_qty', 0)
            ->update(['status' => BatchStatus::Depleted->value]);

        Batch::query()
            ->where('product_id', $productId)
            ->whereDate('expiry_date', '>=', today())
            ->where('available_qty', '>', 0)
            ->update(['status' => BatchStatus::Active->value]);
    }

    private function deriveStatus(string $expiryDate, int $availableQty): BatchStatus
    {
        if (Carbon::parse($expiryDate)->isPast() && ! Carbon::parse($expiryDate)->isToday()) {
            return BatchStatus::Expired;
        }

        return $availableQty > 0 ? BatchStatus::Active : BatchStatus::Depleted;
    }

    private function ensureValidQuantities(int $initialQty, int $availableQty): void
    {
        if ($availableQty > $initialQty) {
            throw ValidationException::withMessages([
                'available_qty' => ['Available quantity cannot be greater than the initial quantity.'],
            ]);
        }
    }
}
