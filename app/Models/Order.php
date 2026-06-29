<?php

namespace App\Models;

use App\Enums\ChannelName;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_ref',
    'channel',
    'external_order_id',
    'customer_name',
    'total_amount',
    'status',
    'ordered_at',
    'processed_at',
    'raw_payload_checksum',
])]
class Order extends Model
{
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function scopeForChannel(Builder $query, ChannelName|string $channel): void
    {
        $query->where('channel', $channel instanceof ChannelName ? $channel->value : $channel);
    }

    public function scopeForStatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    public function scopeOrderedFrom(Builder $query, $from): void
    {
        $query->where('ordered_at', '>=', $from);
    }

    public function scopeOrderedTo(Builder $query, $to): void
    {
        $query->where('ordered_at', '<=', $to);
    }

    protected function casts(): array
    {
        return [
            'channel' => ChannelName::class,
            'total_amount' => 'decimal:2',
            'ordered_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
