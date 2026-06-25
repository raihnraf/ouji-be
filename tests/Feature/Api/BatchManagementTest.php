<?php

namespace Tests\Feature\Api;

use App\Enums\BatchStatus;
use App\Enums\InventoryMovementType;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

class BatchManagementTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_batch_can_be_created_listed_and_inventory_is_synchronized(): void
    {
        $product = Product::factory()->withInventory()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/batches", [
            'batch_number' => 'BATCH-001',
            'production_date' => Carbon::today()->subDays(7)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(30)->toDateString(),
            'initial_qty' => 20,
            'available_qty' => 18,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.batch.batch_number', 'BATCH-001')
            ->assertJsonPath('data.batch.available_qty', 18)
            ->assertJsonPath('data.batch.status', BatchStatus::Active->value);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 18,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => InventoryMovementType::BatchSync->value,
            'qty' => 18,
            'before_stock' => 0,
            'after_stock' => 18,
        ]);

        $this->getJson("/api/v1/products/{$product->id}/batches")
            ->assertOk()
            ->assertJsonCount(1, 'data.batches');
    }

    public function test_batch_can_be_updated_and_expired_batch_is_not_counted_in_inventory_total(): void
    {
        $product = Product::factory()->withInventory()->create();

        $this->postJson("/api/v1/products/{$product->id}/batches", [
            'batch_number' => 'BATCH-001',
            'production_date' => Carbon::today()->subDays(7)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(30)->toDateString(),
            'initial_qty' => 20,
            'available_qty' => 18,
        ])->assertCreated();

        $batchId = $product->batches()->value('id');

        $response = $this->patchJson("/api/v1/products/{$product->id}/batches/{$batchId}", [
            'expiry_date' => Carbon::today()->subDay()->toDateString(),
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.batch.status', BatchStatus::Expired->value);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 0,
        ]);
    }

    public function test_inventory_mutation_endpoint_is_blocked_when_product_uses_batches(): void
    {
        $product = Product::factory()->withInventory()->create();

        $this->postJson("/api/v1/products/{$product->id}/batches", [
            'batch_number' => 'BATCH-001',
            'production_date' => Carbon::today()->subDays(7)->toDateString(),
            'expiry_date' => Carbon::today()->addDays(30)->toDateString(),
            'initial_qty' => 20,
        ])->assertCreated();

        $this->postJson("/api/v1/products/{$product->id}/inventory/restock", [
            'quantity' => 5,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.product.0', 'Inventory mutations must go through batch management once batches exist for this product.');
    }
}
