<?php

namespace Database\Seeders\Catalog;

use App\Models\Batch;
use App\Models\Inventory;
use App\Models\Product;
use Database\Seeders\Catalog\Data\CatalogSeedData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seed();
    }

    /**
     * @return array{products: array<string, Product>, batches: array<string, array<string, Batch>>}
     */
    public function seed(): array
    {
        $products = $this->seedProducts();

        return [
            'products' => $products,
            'batches' => $this->seedBatches($products),
        ];
    }

    /**
     * @return array<string, Product>
     */
    private function seedProducts(): array
    {
        $catalog = CatalogSeedData::catalog();

        $products = [];

        foreach ($catalog as $key => $definition) {
            $product = Product::query()->updateOrCreate(
                ['sku' => $definition['product']['sku']],
                $definition['product'],
            );

            $inventory = Inventory::query()->updateOrCreate(
                ['product_id' => $product->id],
                $definition['inventory'],
            );

            $product->setRelation('inventory', $inventory);
            $products[$key] = $product;
        }

        return $products;
    }

    /**
     * @param  array<string, Product>  $products
     * @return array<string, array<string, Batch>>
     */
    private function seedBatches(array $products): array
    {
        $batchDefinitions = CatalogSeedData::batchDefinitions();

        $batches = [];

        foreach ($batchDefinitions as $productKey => $definitions) {
            foreach ($definitions as $batchKey => $attributes) {
                $batches[$productKey][$batchKey] = Batch::query()->updateOrCreate(
                    ['batch_number' => $attributes['batch_number']],
                    [
                        'product_id' => $products[$productKey]->id,
                        ...$attributes,
                    ],
                );
            }
        }

        return $batches;
    }
}
