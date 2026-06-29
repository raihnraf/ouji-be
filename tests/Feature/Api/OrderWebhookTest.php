<?php

namespace Tests\Feature\Api;

use App\Enums\ChannelName;
use App\Enums\InventoryMovementType;
use App\Jobs\ProcessIncomingOrderJob;
use App\Models\ChannelStock;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebhookEvent;
use App\Services\OrderProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_endpoint_stores_event_and_dispatches_job_without_creating_order_inline(): void
    {
        Queue::fake();

        Product::factory()->withInventory(['available_stock' => 20])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        $response = $this->postJson('/api/v1/webhooks/shopee/orders', $this->shopeePayload('evt-1001', 'ord-1001'));

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Webhook event received successfully.',
                'data' => [
                    'webhook_event' => [
                        'channel' => ChannelName::Shopee->value,
                        'event_type' => 'order.created',
                        'external_event_id' => 'evt-1001',
                        'processing_status' => 'received',
                        'duplicate' => false,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('webhook_events', [
            'channel' => ChannelName::Shopee->value,
            'external_event_id' => 'evt-1001',
            'processing_status' => 'received',
        ]);

        $this->assertDatabaseCount('orders', 0);
        Queue::assertPushed(ProcessIncomingOrderJob::class, 1);
    }

    public function test_duplicate_webhook_event_is_not_stored_or_dispatched_twice(): void
    {
        Queue::fake();

        Product::factory()->withInventory(['available_stock' => 20])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        $payload = $this->shopeePayload('evt-duplicate', 'ord-duplicate');

        $this->postJson('/api/v1/webhooks/shopee/orders', $payload)->assertOk();

        $response = $this->postJson('/api/v1/webhooks/shopee/orders', $payload);

        $response
            ->assertOk()
            ->assertJsonPath('data.webhook_event.duplicate', true)
            ->assertJsonPath('message', 'Webhook event already received.');

        $this->assertDatabaseCount('webhook_events', 1);
        Queue::assertPushed(ProcessIncomingOrderJob::class, 1);
    }

    public function test_webhook_rejects_invalid_signature_when_channel_secret_is_configured(): void
    {
        Log::spy();

        config()->set('services.marketplace_webhooks.shopee.secret', 'top-secret');

        Product::factory()->withInventory(['available_stock' => 20])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        $payload = $this->shopeePayload('evt-signed-bad', 'ord-signed-bad');
        $payload['signature'] = 'invalid-signature';

        $this->postJson('/api/v1/webhooks/shopee/orders', $payload)
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ]);

        $this->assertDatabaseCount('webhook_events', 1);
        $this->assertDatabaseHas('webhook_events', [
            'channel' => ChannelName::Shopee->value,
            'processing_status' => 'rejected',
        ]);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_webhook_accepts_valid_signature_when_channel_secret_is_configured(): void
    {
        Queue::fake();

        config()->set('services.marketplace_webhooks.shopee.secret', 'top-secret');

        Product::factory()->withInventory(['available_stock' => 20])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        $payload = $this->shopeePayload('evt-signed-good', 'ord-signed-good');
        $payload['signature'] = $this->signPayload($payload, 'top-secret');

        $this->postJson('/api/v1/webhooks/shopee/orders', $payload)
            ->assertOk()
            ->assertJsonPath('data.webhook_event.external_event_id', 'evt-signed-good');

        $this->assertDatabaseHas('webhook_events', [
            'channel' => ChannelName::Shopee->value,
            'external_event_id' => 'evt-signed-good',
        ]);
        Queue::assertPushed(ProcessIncomingOrderJob::class, 1);
    }

    public function test_processing_webhook_creates_order_deducts_stock_and_triggers_sync(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 20])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        ChannelStock::factory()->for($product)->create([
            'channel_name' => ChannelName::Shopee->value,
            'stock' => 20,
        ]);
        ChannelStock::factory()->for($product)->create([
            'channel_name' => ChannelName::Tokopedia->value,
            'stock' => 20,
        ]);

        $response = $this->postJson('/api/v1/webhooks/shopee/orders', $this->shopeePayload('evt-2001', 'ord-2001', 3, 15000));

        $response->assertOk();

        $order = Order::query()->where('channel', ChannelName::Shopee->value)->where('external_order_id', 'ord-2001')->first();

        $this->assertNotNull($order);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'processed',
        ]);
        $this->assertDatabaseHas('invoices', [
            'order_id' => $order->id,
            'status' => 'paid',
            'total_amount' => '45000.00',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku' => 'OUJI-ORDER-001',
            'qty' => 3,
        ]);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 17,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'movement_type' => InventoryMovementType::OrderDeduction->value,
            'qty' => -3,
            'before_stock' => 20,
            'after_stock' => 17,
        ]);
        $this->assertDatabaseHas('webhook_events', [
            'channel' => ChannelName::Shopee->value,
            'external_event_id' => 'evt-2001',
            'processing_status' => 'processed',
        ]);
        $this->assertDatabaseHas('channel_stocks', [
            'product_id' => $product->id,
            'channel_name' => ChannelName::Shopee->value,
            'stock' => 17,
            'last_sync_status' => 'success',
        ]);
        $this->assertDatabaseHas('channel_stocks', [
            'product_id' => $product->id,
            'channel_name' => ChannelName::Tokopedia->value,
            'stock' => 17,
            'last_sync_status' => 'success',
        ]);
        $this->assertDatabaseHas('sync_logs', [
            'product_id' => $product->id,
            'channel_name' => ChannelName::Shopee->value,
            'requested_stock' => 17,
            'response_status' => 'success',
        ]);
    }

    public function test_reprocessing_same_webhook_event_does_not_create_duplicate_order_or_double_deduct_stock(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 20])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        $this->postJson('/api/v1/webhooks/shopee/orders', $this->shopeePayload('evt-3001', 'ord-3001', 2, 15000))->assertOk();

        $webhookEvent = WebhookEvent::query()->where('external_event_id', 'evt-3001')->firstOrFail();

        app(OrderProcessingService::class)->processWebhookEvent($webhookEvent->id);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 18,
        ]);
    }

    public function test_processing_failure_marks_event_failed_and_rolls_back_partial_order_data(): void
    {
        Queue::fake();

        $product = Product::factory()->withInventory(['available_stock' => 1])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        $this->postJson('/api/v1/webhooks/tokopedia/orders', $this->tokopediaPayload('evt-failed', 'ord-failed', 2, 20000))
            ->assertOk();

        $webhookEvent = WebhookEvent::query()->where('external_event_id', 'evt-failed')->firstOrFail();

        try {
            app(OrderProcessingService::class)->processWebhookEvent($webhookEvent->id);
            $this->fail('Expected insufficient stock exception was not thrown.');
        } catch (\Throwable $exception) {
            $this->assertStringContainsString('Insufficient stock for SKU [OUJI-ORDER-001]', $exception->getMessage());
        }

        $this->assertDatabaseHas('webhook_events', [
            'channel' => ChannelName::Tokopedia->value,
            'external_event_id' => 'evt-failed',
            'processing_status' => 'failed',
        ]);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 1,
        ]);
    }

    public function test_validation_error_uses_consistent_json_shape_for_webhooks(): void
    {
        $response = $this->postJson('/api/v1/webhooks/tiktok/orders', [
            'event_type' => '',
            'external_event_id' => '',
            'order' => [
                'external_order_id' => '',
                'ordered_at' => '',
                'items' => [],
            ],
        ]);

        $response
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed.',
            ]);

        $this->assertDatabaseHas('webhook_events', [
            'channel' => ChannelName::Tiktok->value,
            'processing_status' => 'rejected',
        ]);
    }

    public function test_webhook_rate_limit_uses_consistent_error_shape(): void
    {
        Queue::fake();

        Product::factory()->withInventory(['available_stock' => 20])->create([
            'sku' => 'OUJI-ORDER-001',
        ]);

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->postJson(
                '/api/v1/webhooks/shopee/orders',
                $this->shopeePayload("evt-rate-{$attempt}", "ord-rate-{$attempt}"),
            )->assertOk();
        }

        $response = $this->postJson(
            '/api/v1/webhooks/shopee/orders',
            $this->shopeePayload('evt-rate-11', 'ord-rate-11'),
        );

        $response
            ->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Too many requests. Please retry later.',
            ])
            ->assertJsonStructure([
                'meta' => ['retry_after'],
            ]);
    }

    private function shopeePayload(string $eventId, string $orderId, int $qty = 2, int $unitPrice = 15000): array
    {
        return [
            'event_type' => 'order.created',
            'external_event_id' => $eventId,
            'order' => [
                'external_order_id' => $orderId,
                'customer_name' => 'Raihan',
                'ordered_at' => '2026-06-25T15:00:00+00:00',
                'total_amount' => $qty * $unitPrice,
                'items' => [
                    [
                        'sku' => 'OUJI-ORDER-001',
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                    ],
                ],
            ],
        ];
    }

    private function tokopediaPayload(string $eventId, string $orderId, int $qty = 2, int $unitPrice = 15000): array
    {
        return [
            'event_type' => 'order.created',
            'external_event_id' => $eventId,
            'order' => [
                'external_order_id' => $orderId,
                'customer_name' => 'Raihan',
                'ordered_at' => '2026-06-25T15:00:00+00:00',
                'total_amount' => $qty * $unitPrice,
                'items' => [
                    [
                        'sku' => 'OUJI-ORDER-001',
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                    ],
                ],
            ],
        ];
    }

    private function signPayload(array $payload, string $secret): string
    {
        return hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), $secret);
    }
}
