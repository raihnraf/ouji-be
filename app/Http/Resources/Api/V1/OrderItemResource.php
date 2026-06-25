<?php

namespace App\Http\Resources\Api\V1;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrderItem */
class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'order_id' => (int) $this->order_id,
            'product_id' => (int) $this->product_id,
            'sku' => $this->sku,
            'qty' => (int) $this->qty,
            'unit_price' => $this->unit_price,
            'subtotal' => $this->subtotal,
            'product' => $this->whenLoaded('product', fn (): array => [
                'id' => (int) $this->product->id,
                'name' => $this->product->name,
                'sku' => $this->product->sku,
            ]),
            'batch_allocations' => $this->whenLoaded('batchAllocations', fn (): array => BatchAllocationResource::collection($this->batchAllocations)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
