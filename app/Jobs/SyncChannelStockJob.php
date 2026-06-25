<?php

namespace App\Jobs;

use App\Services\MarketplaceSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncChannelStockJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $channelStockId,
        public readonly int $targetStock,
        public readonly bool $simulateFailure = false,
    ) {}

    public function handle(MarketplaceSyncService $marketplaceSyncService): void
    {
        $marketplaceSyncService->syncChannelStock(
            $this->channelStockId,
            $this->targetStock,
            $this->simulateFailure,
        );
    }
}
