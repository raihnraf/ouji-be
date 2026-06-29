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

    public function test_sales_summary_accepts_date_from_and_date_to_aliases(): void
    {
        $product = Product::factory()->withInventory()->create([
            'name' => 'Alias Report Product',
            'sku' => 'REPORT-ALIAS',
        ]);

        $orderInRange = Order::query()->create([
            'order_ref' => 'ORDER-ALIAS-001',
            'channel' => 'shopee',
            'external_order_id' => 'report-alias-001',
            'customer_name' => 'Alias Buyer',
            'total_amount' => 20000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-26 08:00:00'),
            'processed_at' => Carbon::parse('2026-06-26 08:05:00'),
            'raw_payload_checksum' => 'alias-checksum-1',
        ]);
        OrderItem::query()->create([
            'order_id' => $orderInRange->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'qty' => 1,
            'unit_price' => 20000,
            'subtotal' => 20000,
        ]);

        $orderOutsideRange = Order::query()->create([
            'order_ref' => 'ORDER-ALIAS-002',
            'channel' => 'tokopedia',
            'external_order_id' => 'report-alias-002',
            'customer_name' => 'Outside Buyer',
            'total_amount' => 50000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-27 08:00:00'),
            'processed_at' => Carbon::parse('2026-06-27 08:05:00'),
            'raw_payload_checksum' => 'alias-checksum-2',
        ]);
        OrderItem::query()->create([
            'order_id' => $orderOutsideRange->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'qty' => 2,
            'unit_price' => 25000,
            'subtotal' => 50000,
        ]);

        $this->getJson('/api/v1/reports/sales-summary?date_from=2026-06-26&date_to=2026-06-26')
            ->assertOk()
            ->assertJsonPath('data.summary.total_orders', 1)
            ->assertJsonPath('data.summary.total_revenue', '20000.00')
            ->assertJsonPath('data.products.0.sku', 'REPORT-ALIAS');
    }

    public function test_sales_summary_export_returns_filtered_csv_rows(): void
    {
        $productInRange = Product::factory()->withInventory()->create([
            'name' => 'Export Alpha',
            'sku' => 'EXPORT-ALPHA',
        ]);
        $productOutsideRange = Product::factory()->withInventory()->create([
            'name' => 'Export Beta',
            'sku' => 'EXPORT-BETA',
        ]);

        $orderInRange = Order::query()->create([
            'order_ref' => 'ORDER-EXPORT-001',
            'channel' => 'shopee',
            'external_order_id' => 'export-001',
            'customer_name' => 'Export Buyer',
            'total_amount' => 45000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-28 08:00:00'),
            'processed_at' => Carbon::parse('2026-06-28 08:05:00'),
            'raw_payload_checksum' => 'export-checksum-1',
        ]);
        OrderItem::query()->create([
            'order_id' => $orderInRange->id,
            'product_id' => $productInRange->id,
            'sku' => $productInRange->sku,
            'qty' => 3,
            'unit_price' => 15000,
            'subtotal' => 45000,
        ]);

        $orderOutsideRange = Order::query()->create([
            'order_ref' => 'ORDER-EXPORT-002',
            'channel' => 'tokopedia',
            'external_order_id' => 'export-002',
            'customer_name' => 'Outside Buyer',
            'total_amount' => 20000,
            'status' => 'processed',
            'ordered_at' => Carbon::parse('2026-06-29 08:00:00'),
            'processed_at' => Carbon::parse('2026-06-29 08:05:00'),
            'raw_payload_checksum' => 'export-checksum-2',
        ]);
        OrderItem::query()->create([
            'order_id' => $orderOutsideRange->id,
            'product_id' => $productOutsideRange->id,
            'sku' => $productOutsideRange->sku,
            'qty' => 1,
            'unit_price' => 20000,
            'subtotal' => 20000,
        ]);

        $response = $this->get('/api/v1/reports/sales-summary/export?date_from=2026-06-28&date_to=2026-06-28&channel=shopee');

        $response->assertOk();
        $this->assertSame('text/csv; charset=UTF-8', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment; filename="sales-summary-', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('EXPORT-ALPHA', (string) $response->getContent());
        $this->assertStringNotContainsString('EXPORT-BETA', (string) $response->getContent());
    }

    public function test_inventory_and_low_stock_exports_return_csv_using_current_filters(): void
    {
        $productA = Product::factory()->withInventory()->create([
            'name' => 'Inventory Export Alpha',
            'sku' => 'INV-EXPORT-ALPHA',
            'status' => ProductStatus::Active->value,
        ]);
        $productA->inventory()->update([
            'available_stock' => 12,
            'reserved_stock' => 1,
            'safety_stock' => 3,
        ]);

        $productB = Product::factory()->withInventory()->create([
            'name' => 'Inventory Export Beta',
            'sku' => 'INV-EXPORT-BETA',
            'status' => ProductStatus::Inactive->value,
        ]);
        $productB->inventory()->update([
            'available_stock' => 2,
            'reserved_stock' => 0,
            'safety_stock' => 5,
        ]);

        $inventoryExport = $this->get('/api/v1/reports/inventory-summary/export?status=active');

        $inventoryExport->assertOk();
        $this->assertStringContainsString('INV-EXPORT-ALPHA', (string) $inventoryExport->getContent());
        $this->assertStringNotContainsString('INV-EXPORT-BETA', (string) $inventoryExport->getContent());

        $lowStockExport = $this->get('/api/v1/reports/low-stock/export?threshold=3');

        $lowStockExport->assertOk();
        $this->assertStringContainsString('INV-EXPORT-BETA', (string) $lowStockExport->getContent());
        $this->assertStringNotContainsString('INV-EXPORT-ALPHA', (string) $lowStockExport->getContent());
    }

    public function test_near_expiry_export_returns_csv_using_current_filters(): void
    {
        $product = Product::factory()->withInventory()->create([
            'name' => 'Near Expiry Export Product',
            'sku' => 'EXP-EXPORT',
        ]);

        Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'EXP-EXPORT-SOON',
            'production_date' => Carbon::today()->subDays(10)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(7)->toDateString(),
            'initial_qty' => 5,
            'available_qty' => 4,
            'status' => BatchStatus::Active->value,
        ]);
        Batch::query()->create([
            'product_id' => $product->id,
            'batch_number' => 'EXP-EXPORT-LATE',
            'production_date' => Carbon::today()->subDays(10)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(40)->toDateString(),
            'initial_qty' => 5,
            'available_qty' => 4,
            'status' => BatchStatus::Active->value,
        ]);

        $response = $this->get('/api/v1/reports/near-expiry/export?days=14');

        $response->assertOk();
        $this->assertStringContainsString('EXP-EXPORT-SOON', (string) $response->getContent());
        $this->assertStringNotContainsString('EXP-EXPORT-LATE', (string) $response->getContent());
    }
}
