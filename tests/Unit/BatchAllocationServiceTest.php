<?php

namespace Tests\Unit;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\BatchAllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BatchAllocationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fefo_allocation_skips_expired_batches_and_allocates_earliest_expiry_first(): void
    {
        $product = Product::factory()->withInventory()->create([
            'sku' => 'OUJI-UNIT-BATCH',
        ]);

        Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'UNIT-EXPIRED',
            'production_date' => Carbon::today()->subDays(20)->toDateString(),
            'expiry_date' => Carbon::today()->subDay()->toDateString(),
            'initial_qty' => 10,
            'available_qty' => 10,
            'status' => BatchStatus::Expired->value,
        ]);

        $firstBatch = Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'UNIT-FIRST',
            'production_date' => Carbon::today()->subDays(10)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(2)->toDateString(),
            'initial_qty' => 2,
            'available_qty' => 2,
            'status' => BatchStatus::Active->value,
        ]);

        $secondBatch = Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'UNIT-SECOND',
            'production_date' => Carbon::today()->subDays(8)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(8)->toDateString(),
            'initial_qty' => 5,
            'available_qty' => 5,
            'status' => BatchStatus::Active->value,
        ]);

        $order = Order::query()->create([
            'order_ref' => 'UNIT-ORDER-001',
            'channel' => 'shopee',
            'external_order_id' => 'unit-order-001',
            'customer_name' => 'Unit Test',
            'total_amount' => 10000,
            'status' => 'processed',
            'ordered_at' => Carbon::now(),
            'processed_at' => Carbon::now(),
            'raw_payload_checksum' => 'checksum',
        ]);

        $orderItem = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'qty' => 3,
            'unit_price' => 10000,
            'subtotal' => 30000,
        ]);

        $allocations = app(BatchAllocationService::class)->allocate($product, $orderItem, 3);

        $this->assertCount(2, $allocations);
        $this->assertSame($firstBatch->id, $allocations[0]->batch_id);
        $this->assertSame(2, $allocations[0]->allocated_qty);
        $this->assertSame($secondBatch->id, $allocations[1]->batch_id);
        $this->assertSame(1, $allocations[1]->allocated_qty);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'batch_id' => $firstBatch->id,
            'reference_type' => 'order_item',
            'reference_id' => $orderItem->id,
            'movement_type' => 'order_deduction',
            'qty' => -2,
            'before_stock' => 2,
            'after_stock' => 0,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'batch_id' => $secondBatch->id,
            'reference_type' => 'order_item',
            'reference_id' => $orderItem->id,
            'movement_type' => 'order_deduction',
            'qty' => -1,
            'before_stock' => 5,
            'after_stock' => 4,
        ]);
    }
}
