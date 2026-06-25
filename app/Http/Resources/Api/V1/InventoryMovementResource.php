<?php

namespace App\Http\Resources\Api\V1;

use App\Models\InventoryMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryMovement */
class InventoryMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'product_id' => (int) $this->product_id,
            'product' => $this->whenLoaded('product', fn (): array => [
                'id' => (int) $this->product->id,
                'name' => $this->product->name,
                'sku' => $this->product->sku,
            ]),
            'batch_id' => $this->batch_id === null ? null : (int) $this->batch_id,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id === null ? null : (int) $this->reference_id,
            'movement_type' => $this->movement_type->value,
            'qty' => (int) $this->qty,
            'before_stock' => (int) $this->before_stock,
            'after_stock' => (int) $this->after_stock,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
