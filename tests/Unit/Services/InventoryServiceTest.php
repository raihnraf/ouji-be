<?php

namespace Tests\Unit\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Batch;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inventoryService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventoryService = app(InventoryService::class);
    }

    public function test_reserve_stock_reduces_available_and_increases_reserved(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 10])->create();

        $inventory = $this->inventoryService->reserve($product, 4);

        $this->assertSame(6, (int) $inventory->available_stock);
        $this->assertSame(4, (int) $inventory->reserved_stock);
    }

    public function test_reserve_stock_throws_exception_if_insufficient(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 5])->create();

        $this->expectException(InsufficientStockException::class);
        $this->inventoryService->reserve($product, 6);
    }

    public function test_reserve_stock_throws_exception_if_product_has_batches(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 10])->create();
        Batch::factory()->create([
            'product_id' => $product->id,
            'initial_qty' => 10,
            'available_qty' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $this->inventoryService->reserve($product, 2);
    }

    public function test_release_stock_without_consume_restores_available_stock(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 10])->create();
        $this->inventoryService->reserve($product, 4);

        $inventory = $this->inventoryService->release($product, 3, consume: false);

        $this->assertSame(9, (int) $inventory->available_stock);
        $this->assertSame(1, (int) $inventory->reserved_stock);
    }

    public function test_release_stock_with_consume_does_not_restore_available_stock(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 10])->create();
        $this->inventoryService->reserve($product, 4);

        $inventory = $this->inventoryService->release($product, 3, consume: true);

        $this->assertSame(6, (int) $inventory->available_stock);
        $this->assertSame(1, (int) $inventory->reserved_stock);
    }
}
