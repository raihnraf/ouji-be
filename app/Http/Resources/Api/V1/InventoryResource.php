<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Inventory */
class InventoryResource extends JsonResource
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
                'brand' => $this->product->brand,
                'status' => $this->product->status->value,
            ]),
            'available_stock' => (int) $this->available_stock,
            'reserved_stock' => (int) $this->reserved_stock,
            'safety_stock' => (int) $this->safety_stock,
            'last_adjusted_at' => $this->last_adjusted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
