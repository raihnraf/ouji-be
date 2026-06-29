<?php

namespace Tests\Feature\Api;

use App\Enums\ChannelName;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrderReadAndManualTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_manual_order_endpoint_processes_order_and_returns_created_order(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 10])->create([
            'sku' => 'ORD-MANUAL-001',
        ]);

        $this->postJson('/api/v1/orders/manual', [
            'channel' => ChannelName::Shopee->value,
            'external_event_id' => 'manual-event-001',
            'external_order_id' => 'manual-order-001',
            'customer_name' => 'Manual Buyer',
            'ordered_at' => '2026-06-25T15:00:00+00:00',
            'total_amount' => 30000,
            'items' => [
                [
                    'sku' => 'ORD-MANUAL-001',
                    'qty' => 2,
                    'unit_price' => 15000,
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.order.channel', ChannelName::Shopee->value)
            ->assertJsonPath('data.order.invoice.status', 'paid')
            ->assertJsonPath('data.order.items.0.sku', 'ORD-MANUAL-001')
            ->assertJsonPath('data.order.items.0.qty', 2);

        $this->assertDatabaseHas('orders', [
            'channel' => ChannelName::Shopee->value,
            'external_order_id' => 'manual-order-001',
        ]);
        $this->assertDatabaseHas('invoices', [
            'order_id' => Order::query()->where('external_order_id', 'manual-order-001')->value('id'),
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 8,
        ]);
    }

    public function test_order_index_returns_paginated_orders(): void
    {
        $order = Order::query()->create([
            'order_ref' => 'SHOPEE-ORDER-READ-001',
            'channel' => ChannelName::Shopee->value,
            'external_order_id' => 'order-read-001',
            'customer_name' => 'Order Reader',
            'total_amount' => 25000,
            'status' => 'processed',
            'ordered_at' => now(),
            'processed_at' => now(),
            'raw_payload_checksum' => str_repeat('a', 64),
        ]);

        $this->getJson('/api/v1/orders?search=order-read-001')
            ->assertOk()
            ->assertJsonPath('data.orders.0.id', $order->id)
            ->assertJsonPath('data.orders.0.external_order_id', 'order-read-001')
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public function test_order_show_returns_order_with_items(): void
    {
        $product = Product::factory()->withInventory()->create([
            'sku' => 'ORD-SHOW-001',
            'name' => 'Order Show Product',
        ]);
        $order = Order::query()->create([
            'order_ref' => 'TOKOPEDIA-ORDER-SHOW-001',
            'channel' => ChannelName::Tokopedia->value,
            'external_order_id' => 'order-show-001',
            'customer_name' => 'Show Buyer',
            'total_amount' => 17000,
            'status' => 'processed',
            'ordered_at' => now(),
            'processed_at' => now(),
            'raw_payload_checksum' => str_repeat('b', 64),
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'sku' => 'ORD-SHOW-001',
            'qty' => 1,
            'unit_price' => 17000,
            'subtotal' => 17000,
        ]);
        $order->invoice()->create([
            'invoice_number' => 'INV-20260625-000001',
            'status' => 'paid',
            'total_amount' => 17000,
            'issued_at' => now(),
            'paid_at' => now(),
        ]);

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.order.id', $order->id)
            ->assertJsonPath('data.order.invoice.invoice_number', 'INV-20260625-000001')
            ->assertJsonPath('data.order.items.0.product.name', 'Order Show Product')
            ->assertJsonPath('data.order.items.0.sku', 'ORD-SHOW-001');
    }

    public function test_order_index_accepts_date_from_and_date_to_aliases(): void
    {
        Order::query()->create([
            'order_ref' => 'SHOPEE-ORDER-ALIAS-001',
            'channel' => ChannelName::Shopee->value,
            'external_order_id' => 'order-alias-001',
            'customer_name' => 'Alias Buyer',
            'total_amount' => 19000,
            'status' => 'processed',
            'ordered_at' => '2026-06-26 09:00:00',
            'processed_at' => '2026-06-26 09:05:00',
            'raw_payload_checksum' => str_repeat('c', 64),
        ]);

        Order::query()->create([
            'order_ref' => 'SHOPEE-ORDER-ALIAS-002',
            'channel' => ChannelName::Shopee->value,
            'external_order_id' => 'order-alias-002',
            'customer_name' => 'Outside Range',
            'total_amount' => 21000,
            'status' => 'processed',
            'ordered_at' => '2026-06-27 09:00:00',
            'processed_at' => '2026-06-27 09:05:00',
            'raw_payload_checksum' => str_repeat('d', 64),
        ]);

        $this->getJson('/api/v1/orders?date_from=2026-06-26&date_to=2026-06-26')
            ->assertOk()
            ->assertJsonCount(1, 'data.orders')
            ->assertJsonPath('data.orders.0.external_order_id', 'order-alias-001');
    }
}
