<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SyncLog */
class SyncLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'product_id' => (int) $this->product_id,
            'product_name' => $this->product?->name,
            'sku' => $this->product?->sku,
            'channel_name' => $this->channel_name,
            'requested_stock' => (int) $this->requested_stock,
            'response_status' => $this->response_status,
            'response_message' => $this->response_message,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
