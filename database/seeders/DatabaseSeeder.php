<?php

namespace Database\Seeders;

use App\Enums\ChannelName;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'OujiLogix Admin',
            'email' => 'admin@oujilogix.test',
        ]);

        $products = Product::factory()->withInventory()->createMany([
            [
                'name' => 'ar FUM Detergent Capsule 5 in 1',
                'sku' => 'OUJI-ARFUM-5IN1',
                'brand' => 'Ouji Seiyaku',
                'description' => 'Premium detergent capsule for omnichannel demo data.',
                'price' => 89900,
                'status' => ProductStatus::Active->value,
            ],
            [
                'name' => 'Ka Pod Laundry Capsule',
                'sku' => 'OUJI-KAPOD-LAUNDRY',
                'brand' => 'Ouji Seiyaku',
                'description' => 'Laundry capsule sample product for stock mutation flows.',
                'price' => 75900,
                'status' => ProductStatus::Active->value,
            ],
            [
                'name' => 'Fabric Spray Scent Booster',
                'sku' => 'OUJI-FABRIC-SPRAY',
                'brand' => 'Ouji Seiyaku',
                'description' => 'Fabric spray product with stable seed data for demos.',
                'price' => 65900,
                'status' => ProductStatus::Inactive->value,
            ],
        ]);

        foreach ($products as $product) {
            foreach (ChannelName::cases() as $channelName) {
                $product->channelStocks()->create([
                    'channel_name' => $channelName->value,
                    'channel_product_id' => strtoupper("{$channelName->value}-{$product->id}"),
                    'stock' => (int) $product->inventory()->value('available_stock'),
                ]);
            }
        }
    }
}
