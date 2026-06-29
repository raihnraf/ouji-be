<?php

namespace Database\Seeders\Catalog\Data;

use App\Enums\BatchStatus;
use App\Enums\ProductStatus;
use Illuminate\Support\Carbon;

class CatalogSeedData
{
    /**
     * @return array<string, array{product: array<string, mixed>, inventory: array<string, mixed>}>
     */
    public static function catalog(): array
    {
        return [
            'arfum' => [
                'product' => [
                    'name' => 'ar FUM Detergent Capsule 5 in 1 24 Pods',
                    'sku' => 'OUJI-ARFUM-24',
                    'brand' => 'Ouji Seiyaku',
                    'description' => 'Kapsul deterjen premium untuk laundry harian dengan aroma floral tahan lama.',
                    'price' => 89900,
                    'status' => ProductStatus::Active->value,
                ],
                'inventory' => [
                    'available_stock' => 142,
                    'reserved_stock' => 12,
                    'safety_stock' => 40,
                    'last_adjusted_at' => Carbon::parse('2026-06-23 19:13:00'),
                ],
            ],
            'kapod' => [
                'product' => [
                    'name' => 'Ka Pod Laundry Capsule Lavender 18 Pods',
                    'sku' => 'OUJI-KAPOD-LAV-18',
                    'brand' => 'Ouji Seiyaku',
                    'description' => 'Laundry capsule konsentrat untuk kebutuhan refill stok marketplace cepat.',
                    'price' => 75900,
                    'status' => ProductStatus::Active->value,
                ],
                'inventory' => [
                    'available_stock' => 48,
                    'reserved_stock' => 5,
                    'safety_stock' => 55,
                    'last_adjusted_at' => Carbon::parse('2026-06-23 19:13:00'),
                ],
            ],
            'spray' => [
                'product' => [
                    'name' => 'Fabric Spray Scent Booster 300 ml',
                    'sku' => 'OUJI-FABSPRAY-300',
                    'brand' => 'Ouji Seiyaku',
                    'description' => 'Pewangi kain siap semprot untuk kanal online dengan repeat order tinggi.',
                    'price' => 65900,
                    'status' => ProductStatus::Active->value,
                ],
                'inventory' => [
                    'available_stock' => 67,
                    'reserved_stock' => 3,
                    'safety_stock' => 25,
                    'last_adjusted_at' => Carbon::parse('2026-06-14 10:18:00'),
                ],
            ],
            'dish' => [
                'product' => [
                    'name' => 'Dishwashing Liquid Yuzu 750 ml',
                    'sku' => 'OUJI-DISH-YUZU-750',
                    'brand' => 'Ouji Home Care',
                    'description' => 'Sabun cuci piring varian yuzu untuk kanal modern trade dan marketplace.',
                    'price' => 24900,
                    'status' => ProductStatus::Active->value,
                ],
                'inventory' => [
                    'available_stock' => 23,
                    'reserved_stock' => 0,
                    'safety_stock' => 30,
                    'last_adjusted_at' => Carbon::parse('2026-06-18 14:24:00'),
                ],
            ],
            'disinfect' => [
                'product' => [
                    'name' => 'Multipurpose Disinfectant Refill 800 ml',
                    'sku' => 'OUJI-DISINF-REFILL-800',
                    'brand' => 'Ouji Home Care',
                    'description' => 'Refill desinfektan serbaguna yang biasa dipakai untuk promo bundling akhir bulan.',
                    'price' => 38900,
                    'status' => ProductStatus::Active->value,
                ],
                'inventory' => [
                    'available_stock' => 8,
                    'reserved_stock' => 0,
                    'safety_stock' => 18,
                    'last_adjusted_at' => Carbon::parse('2026-06-21 16:10:00'),
                ],
            ],
            'bottle' => [
                'product' => [
                    'name' => 'Baby Bottle Cleanser 600 ml',
                    'sku' => 'OUJI-BBCLEAN-600',
                    'brand' => 'Ouji Baby',
                    'description' => 'Produk legacy dengan stok sisa yang sudah dihentikan dari listing aktif.',
                    'price' => 32900,
                    'status' => ProductStatus::Discontinued->value,
                ],
                'inventory' => [
                    'available_stock' => 0,
                    'reserved_stock' => 0,
                    'safety_stock' => 0,
                    'last_adjusted_at' => Carbon::parse('2026-06-12 09:45:00'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function batchDefinitions(): array
    {
        return [
            'arfum' => [
                'soon' => [
                    'batch_number' => 'ARF240215-A',
                    'production_date' => '2026-02-15',
                    'expiry_date' => '2026-07-10',
                    'initial_qty' => 14,
                    'available_qty' => 4,
                    'status' => BatchStatus::Active->value,
                ],
                'mid' => [
                    'batch_number' => 'ARF240420-B',
                    'production_date' => '2026-04-20',
                    'expiry_date' => '2026-09-08',
                    'initial_qty' => 88,
                    'available_qty' => 88,
                    'status' => BatchStatus::Active->value,
                ],
                'long' => [
                    'batch_number' => 'ARF240528-C',
                    'production_date' => '2026-05-28',
                    'expiry_date' => '2026-11-22',
                    'initial_qty' => 50,
                    'available_qty' => 50,
                    'status' => BatchStatus::Active->value,
                ],
            ],
            'kapod' => [
                'soon' => [
                    'batch_number' => 'KAP240330-A',
                    'production_date' => '2026-03-30',
                    'expiry_date' => '2026-06-30',
                    'initial_qty' => 6,
                    'available_qty' => 0,
                    'status' => BatchStatus::Depleted->value,
                ],
                'near_expiry' => [
                    'batch_number' => 'KAP240512-B',
                    'production_date' => '2026-05-12',
                    'expiry_date' => '2026-07-20',
                    'initial_qty' => 22,
                    'available_qty' => 18,
                    'status' => BatchStatus::Active->value,
                ],
                'long' => [
                    'batch_number' => 'KAP240608-C',
                    'production_date' => '2026-06-08',
                    'expiry_date' => '2026-10-18',
                    'initial_qty' => 30,
                    'available_qty' => 30,
                    'status' => BatchStatus::Active->value,
                ],
            ],
        ];
    }
}
