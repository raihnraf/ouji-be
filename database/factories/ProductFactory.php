<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####??')),
            'brand' => fake()->company(),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 10000, 500000),
            'status' => fake()->randomElement(ProductStatus::values()),
        ];
    }

    public function withInventory(array $inventoryAttributes = []): static
    {
        return $this->afterCreating(function (Product $product) use ($inventoryAttributes): void {
            if ($product->inventory()->doesntExist()) {
                InventoryFactory::new()->for($product)->create($inventoryAttributes);
            }
        });
    }
}
