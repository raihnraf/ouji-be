<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ChannelStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ChannelStock */
class ChannelStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'product_id' => (int) $this->product_id,
            'channel_name' => $this->channel_name->value,
            'channel_product_id' => $this->channel_product_id,
            'stock' => (int) $this->stock,
            'last_sync_status' => $this->last_sync_status,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
