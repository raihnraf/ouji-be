<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'product_id',
    'batch_number',
    'production_date',
    'expiry_date',
    'initial_qty',
    'available_qty',
    'status',
])]
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(BatchAllocation::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', BatchStatus::Active);
    }

    public function scopeNotExpired(Builder $query): void
    {
        $query->whereDate('expiry_date', '>=', today());
    }

    public function scopeExpired(Builder $query): void
    {
        $query->whereDate('expiry_date', '<', today());
    }

    public function scopeHasAvailableQty(Builder $query): void
    {
        $query->where('available_qty', '>', 0);
    }

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'expiry_date' => 'date',
            'status' => BatchStatus::class,
        ];
    }
}
