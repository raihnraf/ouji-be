<?php

namespace App\Jobs;

use App\Services\OrderProcessingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessIncomingOrderJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $webhookEventId,
    ) {
        $this->onQueue('webhooks');
    }

    public function handle(OrderProcessingService $orderProcessingService): void
    {
        $orderProcessingService->processWebhookEvent($this->webhookEventId);
    }
}
