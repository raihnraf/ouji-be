<?php

namespace App\Models;

use App\Enums\InventoryMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'batch_id',
    'reference_type',
    'reference_id',
    'movement_type',
    'qty',
    'before_stock',
    'after_stock',
    'notes',
])]
class InventoryMovement extends Model
{
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function casts(): array
    {
        return [
            'movement_type' => InventoryMovementType::class,
        ];
    }
}
