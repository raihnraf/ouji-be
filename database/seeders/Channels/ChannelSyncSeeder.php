<?php

namespace Database\Seeders\Channels;

use App\Enums\ChannelName;
use App\Models\ChannelStock;
use App\Models\Product;
use App\Models\SyncLog;
use Database\Seeders\Catalog\CatalogSeeder;
use Database\Seeders\Channels\Data\ChannelSyncSeedData;
use Database\Seeders\Concerns\StampsSeedModels;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ChannelSyncSeeder extends Seeder
{
    use StampsSeedModels;
    use WithoutModelEvents;

    public function run(): void
    {
        $catalog = app(CatalogSeeder::class)->seed();

        $this->seed($catalog['products']);
    }

    /**
     * @param  array<string, Product>  $products
     */
    public function seed(array $products): void
    {
        $syncBases = ChannelSyncSeedData::syncBases();

        $productKeys = array_keys($products);

        foreach ($productKeys as $productIndex => $productKey) {
            $product = $products[$productKey]->loadMissing('inventory');
            $currentStock = (int) $product->inventory->available_stock;

            foreach (ChannelName::cases() as $channel) {
                $syncedAt = $syncBases[$channel->value]->copy()->addMinutes($productIndex * 7);

                $channelStock = ChannelStock::query()->updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'channel_name' => $channel->value,
                    ],
                    [
                        'channel_product_id' => $this->channelProductId($channel, $product->sku),
                        'stock' => $currentStock,
                        'last_sync_status' => 'success',
                        'synced_at' => $syncedAt,
                    ],
                );

                $this->stamp($channelStock, $syncedAt, $syncedAt);

                $syncLog = SyncLog::query()->updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'channel_name' => $channel->value,
                        'response_status' => 'success',
                        'synced_at' => $syncedAt,
                    ],
                    [
                        'requested_stock' => $currentStock,
                        'response_message' => "Stock synced to {$channel->value} successfully.",
                    ],
                );

                $this->stamp($syncLog, $syncedAt, $syncedAt);
            }
        }

        $failedLogs = ChannelSyncSeedData::failedLogs($products);

        foreach ($failedLogs as $log) {
            $syncLog = SyncLog::query()->updateOrCreate(
                [
                    'product_id' => $log['product']->id,
                    'channel_name' => $log['channel']->value,
                    'response_status' => 'failed',
                    'synced_at' => $log['synced_at'],
                ],
                [
                    'requested_stock' => $log['requested_stock'],
                    'response_message' => $log['response_message'],
                ],
            );

            $this->stamp($syncLog, $log['synced_at'], $log['synced_at']);
        }
    }

    private function channelProductId(ChannelName $channel, string $sku): string
    {
        $prefix = match ($channel) {
            ChannelName::Shopee => 'SHP',
            ChannelName::Tokopedia => 'TKP',
            ChannelName::Tiktok => 'TTS',
        };

        return $prefix.'-'.Str::upper($sku);
    }
}
