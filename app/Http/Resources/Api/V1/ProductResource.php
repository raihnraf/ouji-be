<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'brand' => $this->brand,
            'description' => $this->description,
            'price' => $this->price,
            'status' => $this->status->value,
            'inventory' => $this->whenLoaded('inventory', fn (): array => InventoryResource::make($this->inventory)->resolve()),
            'channel_stocks' => $this->whenLoaded('channelStocks', fn (): array => ChannelStockResource::collection($this->channelStocks)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
