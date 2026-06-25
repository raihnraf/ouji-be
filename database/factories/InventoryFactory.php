<?php

namespace Database\Factories;

use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventory>
 */
class InventoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'available_stock' => 0,
            'reserved_stock' => 0,
            'safety_stock' => 0,
            'last_adjusted_at' => null,
        ];
    }
}
