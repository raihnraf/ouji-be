<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;

class InventoryMovementService
{
    public function log(
        int $productId,
        string $referenceType,
        int $referenceId,
        InventoryMovementType $movementType,
        int $qty,
        int $beforeStock,
        int $afterStock,
        ?string $notes = null,
        ?int $batchId = null
    ): InventoryMovement {
        return InventoryMovement::query()->create([
            'product_id' => $productId,
            'batch_id' => $batchId,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'movement_type' => $movementType->value,
            'qty' => $qty,
            'before_stock' => $beforeStock,
            'after_stock' => $afterStock,
            'notes' => $notes,
        ]);
    }
}
