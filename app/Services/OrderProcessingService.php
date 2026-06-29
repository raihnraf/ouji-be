<?php

namespace App\Services;

use App\Enums\ChannelName;
use App\Enums\InventoryMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebhookEvent;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderProcessingService
{
    public function __construct(
        private readonly BatchAllocationService $batchAllocationService,
        private readonly MarketplaceSyncService $marketplaceSyncService,
        private readonly OrderPayloadParser $orderPayloadParser,
        private readonly OrderInvoiceService $orderInvoiceService,
        private readonly ReportCacheService $reportCacheService,
        private readonly InventoryMovementService $inventoryMovementService,
    ) {}

    public function processWebhookEvent(int $webhookEventId): ?Order
    {
        $webhookEvent = WebhookEvent::query()->find($webhookEventId);

        if ($webhookEvent === null) {
            return null;
        }

        if ($webhookEvent->processing_status === 'processed') {
            return $this->findExistingOrder($webhookEvent);
        }

        $channel = ChannelName::from($webhookEvent->channel);
        $parsedOrder = $this->orderPayloadParser->parse($channel, $webhookEvent->payload);
        $products = $this->loadProductsBySku($parsedOrder['items']);
        $locks = $products->pluck('id')->sort()->values()->map(fn (int $productId) => "order-stock:{$productId}")->all();

        try {
            return $this->withLocks($locks, fn () => $this->processLockedWebhookEvent($webhookEvent->id, $channel, $parsedOrder, $products));
        } catch (\Throwable $exception) {
            WebhookEvent::query()->whereKey($webhookEventId)->update([
                'processing_status' => 'failed',
                'processed_at' => now(),
            ]);

            throw $exception;
        }
    }

    private function processLockedWebhookEvent(int $webhookEventId, ChannelName $channel, array $parsedOrder, Collection $products): ?Order
    {
        return DB::transaction(function () use ($webhookEventId, $channel, $parsedOrder, $products): ?Order {
            $webhookEvent = WebhookEvent::query()->lockForUpdate()->find($webhookEventId);

            if ($webhookEvent === null) {
                return null;
            }

            if ($webhookEvent->processing_status === 'processed') {
                return $this->findExistingOrder($webhookEvent);
            }

            $webhookEvent->forceFill([
                'processing_status' => 'processing',
            ])->save();

            $existingOrder = Order::query()
                ->where('channel', $channel->value)
                ->where('external_order_id', $parsedOrder['external_order_id'])
                ->first();

            if ($existingOrder !== null) {
                $this->orderInvoiceService->issueForProcessedOrder($existingOrder);

                $webhookEvent->forceFill([
                    'processing_status' => 'processed',
                    'processed_at' => now(),
                ])->save();

                return $existingOrder->load('invoice');
            }

            $inventories = Inventory::query()
                ->whereIn('product_id', $products->pluck('id')->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            foreach ($parsedOrder['items'] as $item) {
                /** @var Product $product */
                $product = $products->get($item['sku']);
                /** @var Inventory $inventory */
                $inventory = $inventories->get($product->id);

                if ((int) $inventory->available_stock < (int) $item['qty']) {
                    throw new InsufficientStockException($item['sku'], (int) $item['qty'], (int) $inventory->available_stock);
                }
            }

            $order = Order::query()->create([
                'order_ref' => $this->orderPayloadParser->generateOrderReference($channel, $parsedOrder['external_order_id']),
                'channel' => $channel->value,
                'external_order_id' => $parsedOrder['external_order_id'],
                'customer_name' => $parsedOrder['customer_name'],
                'total_amount' => $parsedOrder['total_amount'],
                'status' => 'processed',
                'ordered_at' => $parsedOrder['ordered_at'],
                'processed_at' => now(),
                'raw_payload_checksum' => $webhookEvent->payload_checksum,
            ]);

            $affectedProducts = collect();

            foreach ($parsedOrder['items'] as $item) {
                /** @var Product $product */
                $product = $products->get($item['sku']);
                /** @var Inventory $inventory */
                $inventory = $inventories->get($product->id);
                $beforeStock = (int) $inventory->available_stock;
                $afterStock = $beforeStock - (int) $item['qty'];

                $orderItem = $order->items()->create([
                    'product_id' => $product->id,
                    'sku' => $item['sku'],
                    'qty' => (int) $item['qty'],
                    'unit_price' => (float) $item['unit_price'],
                    'subtotal' => (float) $item['qty'] * (float) $item['unit_price'],
                ]);

                $this->batchAllocationService->allocate($product, $orderItem, (int) $item['qty']);

                $inventory->forceFill([
                    'available_stock' => $afterStock,
                    'last_adjusted_at' => now(),
                ])->save();

                $this->inventoryMovementService->log(
                    productId: $product->id,
                    referenceType: 'order',
                    referenceId: $order->id,
                    movementType: InventoryMovementType::OrderDeduction,
                    qty: -1 * (int) $item['qty'],
                    beforeStock: $beforeStock,
                    afterStock: $afterStock,
                    notes: 'Stock deducted from marketplace order processing.'
                );

                $affectedProducts->push($product->id);
            }

            $this->orderInvoiceService->issueForProcessedOrder($order);

            $webhookEvent->forceFill([
                'processing_status' => 'processed',
                'processed_at' => now(),
            ])->save();

            Product::query()
                ->whereIn('id', $affectedProducts->unique()->values()->all())
                ->with(['inventory', 'channelStocks'])
                ->get()
                ->each(fn (Product $product) => $this->marketplaceSyncService->dispatchProductSync($product));

            $this->reportCacheService->invalidate();

            return $order->load(['invoice', 'items.batchAllocations.batch']);
        });
    }

    private function loadProductsBySku(array $items): Collection
    {
        $skus = collect($items)->pluck('sku')->unique()->values();

        $products = Product::query()
            ->whereIn('sku', $skus->all())
            ->with('inventory')
            ->get()
            ->keyBy('sku');

        if ($products->count() !== $skus->count()) {
            $missingSku = $skus->first(fn (string $sku) => ! $products->has($sku));

            throw new RuntimeException("Unknown SKU [{$missingSku}] in incoming order payload.");
        }

        return $products;
    }

    private function withLocks(array $lockKeys, callable $callback): mixed
    {
        if ($lockKeys === []) {
            return $callback();
        }

        $lockKey = Arr::first($lockKeys);
        $remaining = array_slice($lockKeys, 1);

        return Cache::lock($lockKey, 10)->block(5, fn () => $this->withLocks($remaining, $callback));
    }

    private function findExistingOrder(WebhookEvent $webhookEvent): ?Order
    {
        $channel = ChannelName::from($webhookEvent->channel);
        $parsedOrder = $this->orderPayloadParser->parse($channel, $webhookEvent->payload);

        $order = Order::query()
            ->where('channel', $channel->value)
            ->where('external_order_id', $parsedOrder['external_order_id'])
            ->first();

        if ($order === null) {
            return null;
        }

        $this->orderInvoiceService->issueForProcessedOrder($order);

        return $order->load('invoice');
    }
}
