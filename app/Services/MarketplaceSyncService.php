<?php

namespace App\Services;

use App\Jobs\SyncChannelStockJob;
use App\Models\ChannelStock;
use App\Models\Product;
use App\Models\SyncLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MarketplaceSyncService
{
    public function dispatchProductSync(Product $product, bool $simulateFailure = false): int
    {
        $product->loadMissing('inventory', 'channelStocks');

        $targetStock = (int) $product->inventory->available_stock;
        $dispatched = 0;

        foreach ($product->channelStocks as $channelStock) {
            $this->dispatchChannelSync($channelStock, $targetStock, $simulateFailure);
            $dispatched++;
        }

        return $dispatched;
    }

    public function dispatchChannelSync(ChannelStock $channelStock, ?int $targetStock = null, bool $simulateFailure = false): void
    {
        $channelStock->loadMissing('product.inventory');

        SyncChannelStockJob::dispatch(
            $channelStock->id,
            $targetStock ?? (int) $channelStock->product->inventory->available_stock,
            $simulateFailure,
        )->afterCommit();
    }

    public function syncChannelStock(int $channelStockId, int $targetStock, bool $simulateFailure = false): ?SyncLog
    {
        $channelStock = ChannelStock::query()->find($channelStockId);

        if ($channelStock === null) {
            return null;
        }

        return Cache::lock("channel-sync:{$channelStock->id}", 10)->block(5, function () use ($channelStock, $targetStock, $simulateFailure): SyncLog {
            return DB::transaction(function () use ($channelStock, $targetStock, $simulateFailure): SyncLog {
                $channelStock->refresh();

                if ($simulateFailure) {
                    $channelStock->forceFill([
                        'last_sync_status' => 'failed',
                    ])->save();

                    return SyncLog::query()->create([
                        'product_id' => $channelStock->product_id,
                        'channel_name' => $channelStock->channel_name->value,
                        'requested_stock' => $targetStock,
                        'response_status' => 'failed',
                        'response_message' => "Simulated {$channelStock->channel_name->value} sync failure.",
                        'synced_at' => now(),
                    ]);
                }

                $syncedAt = now();

                $channelStock->forceFill([
                    'stock' => $targetStock,
                    'last_sync_status' => 'success',
                    'synced_at' => $syncedAt,
                ])->save();

                return SyncLog::query()->create([
                    'product_id' => $channelStock->product_id,
                    'channel_name' => $channelStock->channel_name->value,
                    'requested_stock' => $targetStock,
                    'response_status' => 'success',
                    'response_message' => "Stock synced to {$channelStock->channel_name->value} successfully.",
                    'synced_at' => $syncedAt,
                ]);
            });
        });
    }
}
