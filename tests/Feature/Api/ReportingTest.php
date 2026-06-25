<?php

namespace Tests\Feature\Api;

use App\Enums\BatchStatus;
use App\Enums\ProductStatus;
use App\Models\Batch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

class ReportingTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_sales_summary_returns_consistent_aggregates_and_product_breakdown(): void
    {
        $productA = Product::factory()->withInventory()->create([
            'name' => 'Alpha Detergent',
            'sku' => 'REPORT-ALPHA',
        ]);
        $productB = Product::factory()->withInventory()->create([
            'name' => 'Beta Spray',
            'sku' => 'REPORT-BETA',
        ]);

        $order1 = Order::query()->create([
            'order_ref' => 'ORDER-001',
            'channel' => 'shopee',
            'external_order_id' => 'ext-001',
            'customer_name' => 'Buyer 1',
            'total_amount' => 50000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-25 10:00:00'),
            'processed_at' => Carbon::parse('2026-06-25 10:10:00'),
            'raw_payload_checksum' => 'checksum-1',
        ]);
        OrderItem::query()->create([
            'order_id' => $order1->id,
            'product_id' => $productA->id,
            'sku' => $productA->sku,
            'qty' => 2,
            'unit_price' => 10000,
            'subtotal' => 20000,
        ]);
        OrderItem::query()->create([
            'order_id' => $order1->id,
            'product_id' => $productB->id,
            'sku' => $productB->sku,
            'qty' => 1,
            'unit_price' => 30000,
            'subtotal' => 30000,
        ]);

        $order2 = Order::query()->create([
            'order_ref' => 'ORDER-002',
            'channel' => 'tokopedia',
            'external_order_id' => 'ext-002',
            'customer_name' => 'Buyer 2',
            'total_amount' => 20000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-26 11:00:00'),
            'processed_at' => Carbon::parse('2026-06-26 11:05:00'),
            'raw_payload_checksum' => 'checksum-2',
        ]);
        OrderItem::query()->create([
            'order_id' => $order2->id,
            'product_id' => $productA->id,
            'sku' => $productA->sku,
            'qty' => 1,
            'unit_price' => 20000,
            'subtotal' => 20000,
        ]);

        $response = $this->getJson('/api/v1/reports/sales-summary?from_date=2026-06-25&to_date=2026-06-30&sort=-revenue&per_page=10');

        $response
            ->assertOk()
            ->assertJsonPath('data.summary.total_orders', 2)
            ->assertJsonPath('data.summary.total_revenue', '70000.00')
            ->assertJsonPath('data.summary.total_units_sold', 4)
            ->assertJsonPath('data.summary.average_order_value', '35000.00')
            ->assertJsonPath('data.channels.0.channel', 'shopee')
            ->assertJsonPath('data.channels.1.channel', 'tokopedia')
            ->assertJsonPath('data.products.0.sku', 'REPORT-ALPHA')
            ->assertJsonPath('data.products.0.units_sold', 3)
            ->assertJsonPath('data.products.0.revenue', '40000.00')
            ->assertJsonPath('data.products.1.sku', 'REPORT-BETA')
            ->assertJsonPath('data.products.1.revenue', '30000.00');
    }

    public function test_inventory_summary_and_low_stock_reports_use_inventory_and_batch_data(): void
    {
        $productA = Product::factory()->withInventory()->create([
            'name' => 'Alpha Detergent',
            'sku' => 'INV-ALPHA',
            'status' => ProductStatus::Active->value,
        ]);
        $productA->inventory()->update([
            'available_stock' => 10,
            'reserved_stock' => 1,
            'safety_stock' => 2,
        ]);

        $productB = Product::factory()->withInventory()->create([
            'name' => 'Beta Spray',
            'sku' => 'INV-BETA',
            'status' => ProductStatus::Active->value,
        ]);
        $productB->inventory()->update([
            'available_stock' => 3,
            'reserved_stock' => 0,
            'safety_stock' => 5,
        ]);
        Batch::query()->create([
            'product_id' => $productB->id,
            'batch_number' => 'BATCH-ACTIVE',
            'production_date' => Carbon::today()->subDays(7)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(20)->toDateString(),
            'initial_qty' => 3,
            'available_qty' => 3,
            'status' => BatchStatus::Active->value,
        ]);

        $productC = Product::factory()->withInventory()->create([
            'name' => 'Gamma Capsule',
            'sku' => 'INV-GAMMA',
            'status' => ProductStatus::Inactive->value,
        ]);
        $productC->inventory()->update([
            'available_stock' => 5,
            'reserved_stock' => 2,
            'safety_stock' => 1,
        ]);

        $inventoryResponse = $this->getJson('/api/v1/reports/inventory-summary?sort=-available_stock&per_page=10');

        $inventoryResponse
            ->assertOk()
            ->assertJsonPath('data.summary.total_products', 3)
            ->assertJsonPath('data.summary.total_available_stock', 18)
            ->assertJsonPath('data.summary.total_reserved_stock', 3)
            ->assertJsonPath('data.summary.tracked_with_batches', 1)
            ->assertJsonPath('data.products.0.sku', 'INV-ALPHA')
            ->assertJsonPath('data.products.1.sku', 'INV-GAMMA')
            ->assertJsonPath('data.products.2.sku', 'INV-BETA')
            ->assertJsonPath('data.products.2.active_batch_count', 1)
            ->assertJsonPath('data.products.2.sellable_batch_qty', 3)
            ->assertJsonPath('data.products.2.low_stock', true);

        $lowStockResponse = $this->getJson('/api/v1/reports/low-stock?sort=-shortage_qty&per_page=10');

        $lowStockResponse
            ->assertOk()
            ->assertJsonPath('data.threshold', 'safety_stock')
            ->assertJsonCount(1, 'data.products')
            ->assertJsonPath('data.products.0.sku', 'INV-BETA')
            ->assertJsonPath('data.products.0.shortage_qty', 2);
    }

    public function test_near_expiry_report_filters_batches_by_days_and_quantity(): void
    {
        $product = Product::factory()->withInventory()->create([
            'name' => 'Near Expiry Product',
            'sku' => 'EXP-ALPHA',
        ]);

        Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'EXP-SOON',
            'production_date' => Carbon::today()->subDays(10)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(5)->toDateString(),
            'initial_qty' => 5,
            'available_qty' => 4,
            'status' => BatchStatus::Active->value,
        ]);
        Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'EXP-LATE',
            'production_date' => Carbon::today()->subDays(10)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(40)->toDateString(),
            'initial_qty' => 5,
            'available_qty' => 4,
            'status' => BatchStatus::Active->value,
        ]);
        Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'EXP-EMPTY',
            'production_date' => Carbon::today()->subDays(10)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(3)->toDateString(),
            'initial_qty' => 5,
            'available_qty' => 0,
            'status' => BatchStatus::Depleted->value,
        ]);

        $response = $this->getJson('/api/v1/reports/near-expiry?days=14&sort=expiry_date&per_page=10');

        $response
            ->assertOk()
            ->assertJsonPath('data.days', 14)
            ->assertJsonCount(1, 'data.batches')
            ->assertJsonPath('data.batches.0.batch_number', 'EXP-SOON')
            ->assertJsonPath('data.batches.0.available_qty', 4)
            ->assertJsonPath('data.batches.0.status', BatchStatus::Active->value);
    }
}
