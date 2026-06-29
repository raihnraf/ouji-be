<?php

namespace Tests\Feature\Api;

use App\Enums\ChannelName;
use App\Models\Order;
use App\Models\Product;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ObservabilityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_events_list_requires_authentication(): void
    {
        $this->getJson('/api/v1/webhook-events')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_webhook_event_detail_requires_authentication(): void
    {
        $webhookEvent = WebhookEvent::query()->create([
            'channel' => ChannelName::Shopee->value,
            'event_type' => 'order.created',
            'external_event_id' => 'evt-auth-detail',
            'payload' => $this->webhookPayload('ord-auth-detail'),
            'payload_checksum' => str_repeat('a', 64),
            'processing_status' => 'received',
            'received_at' => Carbon::parse('2026-06-25 09:00:00'),
        ]);

        $this->getJson("/api/v1/webhook-events/{$webhookEvent->id}")
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_sync_logs_list_requires_authentication(): void
    {
        $this->getJson('/api/v1/sync-logs')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_sync_log_detail_requires_authentication(): void
    {
        $product = Product::factory()->withInventory()->create();

        $syncLog = SyncLog::query()->create([
            'product_id' => $product->id,
            'channel_name' => ChannelName::Shopee->value,
            'requested_stock' => 8,
            'response_status' => 'success',
            'response_message' => 'Stock synced successfully.',
            'synced_at' => Carbon::parse('2026-06-25 09:30:00'),
        ]);

        $this->getJson("/api/v1/sync-logs/{$syncLog->id}")
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_webhook_events_index_returns_filtered_paginated_events_with_safe_preview(): void
    {
        $this->authenticateAdmin();

        $order = Order::query()->create([
            'order_ref' => 'SHOPEE-ORD-WEBHOOK-001',
            'channel' => ChannelName::Shopee->value,
            'external_order_id' => 'ord-webhook-001',
            'customer_name' => 'Webhook Buyer',
            'total_amount' => 30000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-25 09:00:00'),
            'processed_at' => Carbon::parse('2026-06-25 09:05:00'),
            'raw_payload_checksum' => str_repeat('b', 64),
        ]);

        $matchingEvent = WebhookEvent::query()->create([
            'channel' => ChannelName::Shopee->value,
            'event_type' => 'order.created',
            'external_event_id' => 'evt-match-001',
            'payload' => $this->webhookPayload('ord-webhook-001', 'Webhook Buyer', 'sensitive-signature'),
            'payload_checksum' => str_repeat('c', 64),
            'processing_status' => 'processed',
            'received_at' => Carbon::parse('2026-06-25 09:00:00'),
            'processed_at' => Carbon::parse('2026-06-25 09:05:00'),
        ]);

        WebhookEvent::query()->create([
            'channel' => ChannelName::Tokopedia->value,
            'event_type' => 'order.created',
            'external_event_id' => 'evt-other-001',
            'payload' => $this->webhookPayload('ord-other-001', 'Other Buyer'),
            'payload_checksum' => str_repeat('d', 64),
            'processing_status' => 'failed',
            'received_at' => Carbon::parse('2026-06-24 09:00:00'),
            'processed_at' => Carbon::parse('2026-06-24 09:05:00'),
        ]);

        $response = $this->getJson('/api/v1/webhook-events?channel=shopee&processing_status=processed&received_from=2026-06-25&received_to=2026-06-25&search=evt-match&sort=-received_at&per_page=1');

        $response
            ->assertOk()
            ->assertJsonPath('data.webhook_events.0.id', $matchingEvent->id)
            ->assertJsonPath('data.webhook_events.0.order_id', $order->id)
            ->assertJsonPath('data.webhook_events.0.payload_preview.external_order_id', 'ord-webhook-001')
            ->assertJsonPath('data.webhook_events.0.payload_preview.item_count', 1)
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonMissingPath('data.webhook_events.0.payload')
            ->assertJsonMissingPath('data.webhook_events.0.payload_preview.signature');
    }

    public function test_webhook_event_detail_returns_sanitized_payload_and_resolved_order(): void
    {
        $this->authenticateAdmin();

        $order = Order::query()->create([
            'order_ref' => 'TOKOPEDIA-ORD-DETAIL-001',
            'channel' => ChannelName::Tokopedia->value,
            'external_order_id' => 'ord-detail-001',
            'customer_name' => 'Detail Buyer',
            'total_amount' => 45000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-25 10:00:00'),
            'processed_at' => Carbon::parse('2026-06-25 10:05:00'),
            'raw_payload_checksum' => str_repeat('e', 64),
        ]);

        $webhookEvent = WebhookEvent::query()->create([
            'channel' => ChannelName::Tokopedia->value,
            'event_type' => 'order.created',
            'external_event_id' => 'evt-detail-001',
            'payload' => $this->webhookPayload('ord-detail-001', 'Detail Buyer', 'secret-signature'),
            'payload_checksum' => str_repeat('f', 64),
            'processing_status' => 'processed',
            'received_at' => Carbon::parse('2026-06-25 10:00:00'),
            'processed_at' => Carbon::parse('2026-06-25 10:05:00'),
        ]);

        $this->getJson("/api/v1/webhook-events/{$webhookEvent->id}")
            ->assertOk()
            ->assertJsonPath('data.webhook_event.id', $webhookEvent->id)
            ->assertJsonPath('data.webhook_event.order_id', $order->id)
            ->assertJsonPath('data.webhook_event.payload.order.external_order_id', 'ord-detail-001')
            ->assertJsonMissingPath('data.webhook_event.payload.signature');
    }

    public function test_sync_logs_index_returns_filtered_paginated_history(): void
    {
        $this->authenticateAdmin();

        $productA = Product::factory()->withInventory()->create([
            'name' => 'Sync Product A',
            'sku' => 'SYNC-A',
        ]);
        $productB = Product::factory()->withInventory()->create([
            'name' => 'Sync Product B',
            'sku' => 'SYNC-B',
        ]);

        $matchingLog = SyncLog::query()->create([
            'product_id' => $productA->id,
            'channel_name' => ChannelName::Shopee->value,
            'requested_stock' => 14,
            'response_status' => 'success',
            'response_message' => 'Stock synced successfully.',
            'synced_at' => Carbon::parse('2026-06-25 11:00:00'),
        ]);

        SyncLog::query()->create([
            'product_id' => $productB->id,
            'channel_name' => ChannelName::Tokopedia->value,
            'requested_stock' => 9,
            'response_status' => 'failed',
            'response_message' => 'Marketplace timeout.',
            'synced_at' => Carbon::parse('2026-06-24 11:00:00'),
        ]);

        $this->getJson("/api/v1/sync-logs?product_id={$productA->id}&channel=shopee&response_status=success&synced_from=2026-06-25&synced_to=2026-06-25&sort=-synced_at&per_page=1")
            ->assertOk()
            ->assertJsonPath('data.sync_logs.0.id', $matchingLog->id)
            ->assertJsonPath('data.sync_logs.0.product_name', 'Sync Product A')
            ->assertJsonPath('data.sync_logs.0.sku', 'SYNC-A')
            ->assertJsonPath('data.sync_logs.0.channel_name', ChannelName::Shopee->value)
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public function test_sync_log_detail_returns_related_product_data(): void
    {
        $this->authenticateAdmin();

        $product = Product::factory()->withInventory()->create([
            'name' => 'Detail Sync Product',
            'sku' => 'SYNC-DETAIL',
        ]);

        $syncLog = SyncLog::query()->create([
            'product_id' => $product->id,
            'channel_name' => ChannelName::Tiktok->value,
            'requested_stock' => 7,
            'response_status' => 'failed',
            'response_message' => 'Simulated tiktok sync failure.',
            'synced_at' => Carbon::parse('2026-06-25 12:00:00'),
        ]);

        $this->getJson("/api/v1/sync-logs/{$syncLog->id}")
            ->assertOk()
            ->assertJsonPath('data.sync_log.id', $syncLog->id)
            ->assertJsonPath('data.sync_log.product_name', 'Detail Sync Product')
            ->assertJsonPath('data.sync_log.sku', 'SYNC-DETAIL')
            ->assertJsonPath('data.sync_log.channel_name', ChannelName::Tiktok->value);
    }

    private function authenticateAdmin(): void
    {
        Sanctum::actingAs(User::factory()->create(['is_admin' => true]));
    }

    private function webhookPayload(string $orderId, string $customerName = 'Webhook Buyer', ?string $signature = null): array
    {
        $payload = [
            'event_type' => 'order.created',
            'external_event_id' => 'evt-preview',
            'order' => [
                'external_order_id' => $orderId,
                'customer_name' => $customerName,
                'ordered_at' => '2026-06-25T15:00:00+00:00',
                'total_amount' => 30000,
                'items' => [
                    [
                        'sku' => 'OUJI-ORDER-001',
                        'qty' => 1,
                        'unit_price' => 30000,
                    ],
                ],
            ],
        ];

        if ($signature !== null) {
            $payload['signature'] = $signature;
        }

        return $payload;
    }
}
