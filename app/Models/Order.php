<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'ordered_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
