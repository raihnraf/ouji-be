<?php

namespace Database\Factories;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        $initialQty = fake()->numberBetween(10, 100);

        return [
            'product_id' => Product::factory()->withInventory(),
            'batch_number' => strtoupper(fake()->unique()->bothify('BT-######')),
            'production_date' => now()->subDays(10)->toDateString(),
            'expiry_date' => now()->addDays(30)->toDateString(),
            'initial_qty' => $initialQty,
            'available_qty' => $initialQty,
            'status' => BatchStatus::Active->value,
        ];
    }
}
