<?php

namespace Database\Factories;

use App\Enums\ChannelName;
use App\Models\ChannelStock;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelStock>
 */
class ChannelStockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->withInventory(),
            'channel_name' => fake()->randomElement(ChannelName::values()),
            'channel_product_id' => strtoupper(fake()->unique()->bothify('CH-####??')),
            'stock' => 0,
            'last_sync_status' => null,
            'synced_at' => null,
        ];
    }
}
