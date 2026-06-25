<?php

namespace App\Http\Resources\Api\V1;

use App\Models\BatchAllocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BatchAllocation */
class BatchAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'order_item_id' => (int) $this->order_item_id,
            'batch_id' => (int) $this->batch_id,
            'allocated_qty' => (int) $this->allocated_qty,
            'batch' => $this->whenLoaded('batch', fn (): array => BatchResource::make($this->batch)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
