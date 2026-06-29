<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'order_ref' => $this->order_ref,
            'channel' => $this->channel,
            'external_order_id' => $this->external_order_id,
            'customer_name' => $this->customer_name,
            'total_amount' => $this->total_amount,
            'status' => $this->status,
            'ordered_at' => $this->ordered_at?->toIso8601String(),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'invoice' => $this->whenLoaded('invoice', fn (): array => InvoiceResource::make($this->invoice)->resolve()),
            'items' => $this->whenLoaded('items', fn (): array => OrderItemResource::collection($this->items)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
