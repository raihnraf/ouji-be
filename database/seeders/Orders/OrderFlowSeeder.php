<?php

namespace Database\Seeders\Orders;

use App\Enums\ChannelName;
use App\Models\Batch;
use App\Models\BatchAllocation;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\WebhookEvent;
use Database\Seeders\Catalog\CatalogSeeder;
use Database\Seeders\Concerns\StampsSeedModels;
use Database\Seeders\Orders\Data\OrderFlowSeedData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class OrderFlowSeeder extends Seeder
{
    use StampsSeedModels;
    use WithoutModelEvents;

    public function run(): void
    {
        $catalog = app(CatalogSeeder::class)->seed();

        $this->seed($catalog['products'], $catalog['batches']);
    }

    /**
     * @param  array<string, Product>  $products
     * @param  array<string, array<string, Batch>>  $batches
     */
    public function seed(array $products, array $batches): void
    {
        $webhookEvents = [];

        foreach (OrderFlowSeedData::webhookDefinitions($products) as $key => $definition) {
            $webhookEvents[$key] = $this->upsertWebhookEvent(
                channel: $definition['channel'],
                eventType: $definition['event_type'],
                externalEventId: $definition['external_event_id'],
                payload: $definition['payload'],
                processingStatus: $definition['processing_status'],
                receivedAt: $definition['received_at'],
                processedAt: $definition['processed_at'],
            );
        }

        $orders = [];

        foreach (OrderFlowSeedData::orderDefinitions() as $key => $definition) {
            $items = array_map(
                fn (array $item): array => ['product' => $products[$item['product_key']], 'qty' => $item['qty']],
                $definition['items'],
            );

            $orders[$key] = $this->upsertOrder(
                channel: $definition['channel'],
                externalOrderId: $definition['external_order_id'],
                customerName: $definition['customer_name'],
                orderedAt: $definition['ordered_at'],
                processedAt: $definition['processed_at'],
                rawPayloadChecksum: $webhookEvents[$definition['webhook_event_key']]->payload_checksum,
                items: $items,
            );
        }

        foreach (OrderFlowSeedData::batchAllocationDefinitions() as $allocation) {
            $this->upsertBatchAllocation(
                $orders[$allocation['order_key']]['items'][$products[$allocation['product_key']]->sku],
                $batches[$allocation['batch_product_key']][$allocation['batch_key']],
                $allocation['allocated_qty'],
            );
        }

        $this->seedInventoryMovements(OrderFlowSeedData::inventoryMovements($products, $batches, $orders));
    }

    private function upsertWebhookEvent(
        ChannelName $channel,
        string $eventType,
        string $externalEventId,
        array $payload,
        string $processingStatus,
        Carbon $receivedAt,
        ?Carbon $processedAt,
    ): WebhookEvent {
        $event = WebhookEvent::query()->updateOrCreate(
            [
                'channel' => $channel->value,
                'external_event_id' => $externalEventId,
            ],
            [
                'event_type' => $eventType,
                'payload' => $payload,
                'payload_checksum' => $this->payloadChecksum($payload),
                'processing_status' => $processingStatus,
                'received_at' => $receivedAt,
                'processed_at' => $processedAt,
            ],
        );

        $this->stamp($event, $receivedAt, $processedAt ?? $receivedAt);

        return $event;
    }

    /**
     * @param  array<int, array{product: Product, qty: int}>  $items
     * @return array{order: Order, items: array<string, OrderItem>}
     */
    private function upsertOrder(
        ChannelName $channel,
        string $externalOrderId,
        string $customerName,
        Carbon $orderedAt,
        Carbon $processedAt,
        string $rawPayloadChecksum,
        array $items,
    ): array {
        $totalAmount = collect($items)->sum(fn (array $item): float => $item['qty'] * (float) $item['product']->price);

        $order = Order::query()->updateOrCreate(
            [
                'channel' => $channel->value,
                'external_order_id' => $externalOrderId,
            ],
            [
                'order_ref' => Str::upper($channel->value.'-'.$externalOrderId),
                'customer_name' => $customerName,
                'total_amount' => $totalAmount,
                'status' => 'processed',
                'ordered_at' => $orderedAt,
                'processed_at' => $processedAt,
                'raw_payload_checksum' => $rawPayloadChecksum,
            ],
        );

        $this->stamp($order, $orderedAt, $processedAt);

        $createdItems = [];

        foreach ($items as $item) {
            $product = $item['product'];
            $quantity = (int) $item['qty'];
            $unitPrice = (float) $product->price;

            $orderItem = OrderItem::query()->updateOrCreate(
                [
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                ],
                [
                    'qty' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $quantity * $unitPrice,
                ],
            );

            $this->stamp($orderItem, $processedAt, $processedAt);
            $createdItems[$product->sku] = $orderItem;
        }

        return [
            'order' => $order,
            'items' => $createdItems,
        ];
    }

    private function upsertBatchAllocation(OrderItem $orderItem, Batch $batch, int $allocatedQty): void
    {
        $allocation = BatchAllocation::query()->updateOrCreate(
            [
                'order_item_id' => $orderItem->id,
                'batch_id' => $batch->id,
            ],
            [
                'allocated_qty' => $allocatedQty,
            ],
        );

        $this->stamp($allocation, Carbon::parse('2026-06-23 19:13:00'));
    }

    /**
     * @param  array<int, array{created_at: string, data: array<string, mixed>}>  $movements
     */
    private function seedInventoryMovements(array $movements): void
    {
        foreach ($movements as $movement) {
            $model = InventoryMovement::query()->updateOrCreate(
                Arr::only($movement['data'], [
                    'product_id',
                    'batch_id',
                    'reference_type',
                    'reference_id',
                    'movement_type',
                    'qty',
                ]),
                $movement['data'],
            );

            $timestamp = Carbon::parse($movement['created_at']);
            $this->stamp($model, $timestamp, $timestamp);
        }
    }

    private function payloadChecksum(array $payload): string
    {
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
}
