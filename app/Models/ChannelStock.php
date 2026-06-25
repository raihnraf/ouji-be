<?php

namespace App\Models;

use App\Enums\ChannelName;
use Database\Factories\ChannelStockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'channel_name', 'channel_product_id', 'stock', 'last_sync_status', 'synced_at'])]
class ChannelStock extends Model
{
    /** @use HasFactory<ChannelStockFactory> */
    use HasFactory;

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function casts(): array
    {
        return [
            'channel_name' => ChannelName::class,
            'synced_at' => 'datetime',
        ];
    }
}
