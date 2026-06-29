<?php

namespace Tests\Feature\Api;

use App\Enums\BatchStatus;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

class OrderTraceabilityTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_order_traceability_returns_batch_allocations_from_fefo_flow(): void
    {
        $product = Product::factory()->withInventory()->create([
            'sku' => 'OUJI-BATCH-001',
        ]);

        $this->postJson("/api/v1/products/{$product->id}/batches", [
            'batch_number' => 'BATCH-EXPIRED',
            'production_date' => Carbon::today()->subDays(20)->toDateString(),
            'expiry_date' => Carbon::today()->subDay()->toDateString(),
            'initial_qty' => 10,
            'available_qty' => 10,
        ])->assertCreated();

        $this->postJson("/api/v1/products/{$product->id}/batches", [
            'batch_number' => 'BATCH-SOONEST',
            'production_date' => Carbon::today()->subDays(10)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(5)->toDateString(),
            'initial_qty' => 3,
            'available_qty' => 3,
        ])->assertCreated();

        $this->postJson("/api/v1/products/{$product->id}/batches", [
            'batch_number' => 'BATCH-LATER',
            'production_date' => Carbon::today()->subDays(8)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(10)->toDateString(),
            'initial_qty' => 5,
            'available_qty' => 5,
        ])->assertCreated();

        $this->postJson('/api/v1/webhooks/shopee/orders', [
            'event_type' => 'order.created',
            'external_event_id' => 'evt-trace-001',
            'order' => [
                'external_order_id' => 'ord-trace-001',
                'customer_name' => 'Trace Buyer',
                'ordered_at' => Carbon::today()->toIso8601String(),
                'items' => [
                    [
                        'sku' => 'OUJI-BATCH-001',
                        'qty' => 4,
                        'unit_price' => 20000,
                    ],
                ],
            ],
        ])->assertOk();

        $orderItem = $product->orderItems()->firstOrFail();
        $orderId = $orderItem->order_id;

        $this->getJson("/api/v1/orders/{$orderId}/traceability")
            ->assertOk()
            ->assertJsonPath('data.order.items.0.batch_allocations.0.batch.batch_number', 'BATCH-SOONEST')
            ->assertJsonPath('data.order.items.0.batch_allocations.0.allocated_qty', 3)
            ->assertJsonPath('data.order.items.0.batch_allocations.1.batch.batch_number', 'BATCH-LATER')
            ->assertJsonPath('data.order.items.0.batch_allocations.1.allocated_qty', 1);

        $this->assertDatabaseHas('batches', [
            'product_id' => $product->id,
            'batch_number' => 'BATCH-EXPIRED',
            'available_qty' => 10,
            'status' => BatchStatus::Expired->value,
        ]);
        $this->assertDatabaseHas('batches', [
            'product_id' => $product->id,
            'batch_number' => 'BATCH-SOONEST',
            'available_qty' => 0,
            'status' => BatchStatus::Depleted->value,
        ]);
        $this->assertDatabaseHas('batches', [
            'product_id' => $product->id,
            'batch_number' => 'BATCH-LATER',
            'available_qty' => 4,
            'status' => BatchStatus::Active->value,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'batch_id' => $product->batches()->where('batch_number', 'BATCH-SOONEST')->value('id'),
            'reference_type' => 'order_item',
            'reference_id' => $orderItem->id,
            'movement_type' => 'order_deduction',
            'qty' => -3,
            'before_stock' => 3,
            'after_stock' => 0,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'batch_id' => $product->batches()->where('batch_number', 'BATCH-LATER')->value('id'),
            'reference_type' => 'order_item',
            'reference_id' => $orderItem->id,
            'movement_type' => 'order_deduction',
            'qty' => -1,
            'before_stock' => 5,
            'after_stock' => 4,
        ]);
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 4,
        ]);
    }
}
