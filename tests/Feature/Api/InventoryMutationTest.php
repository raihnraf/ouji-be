<?php

namespace Tests\Feature\Api;

use App\Enums\InventoryMovementType;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class InventoryMutationTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_inventory_restock_updates_stock_and_logs_movement(): void
    {
        $product = Product::factory()->withInventory()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/inventory/restock", [
            'quantity' => 25,
            'notes' => 'Warehouse receiving',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.inventory.available_stock', 25)
            ->assertJsonPath('data.movement.movement_type', InventoryMovementType::Restock->value)
            ->assertJsonPath('data.movement.qty', 25)
            ->assertJsonPath('data.movement.before_stock', 0)
            ->assertJsonPath('data.movement.after_stock', 25);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'available_stock' => 25,
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => InventoryMovementType::Restock->value,
            'qty' => 25,
            'before_stock' => 0,
            'after_stock' => 25,
        ]);
    }

    public function test_inventory_adjustment_sets_absolute_stock_and_logs_signed_delta(): void
    {
        $product = Product::factory()->withInventory()->create();

        $product->inventory()->update(['available_stock' => 30]);

        $response = $this->postJson("/api/v1/products/{$product->id}/inventory/adjust", [
            'available_stock' => 18,
            'notes' => 'Stock opname correction',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.inventory.available_stock', 18)
            ->assertJsonPath('data.movement.movement_type', InventoryMovementType::Adjustment->value)
            ->assertJsonPath('data.movement.qty', -12)
            ->assertJsonPath('data.movement.before_stock', 30)
            ->assertJsonPath('data.movement.after_stock', 18);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => InventoryMovementType::Adjustment->value,
            'qty' => -12,
        ]);
    }

    public function test_inventory_adjustment_requires_a_real_change(): void
    {
        $product = Product::factory()->withInventory()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/inventory/adjust", [
            'available_stock' => 0,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed.',
            ])
            ->assertJsonPath('errors.available_stock.0', 'Adjusted stock must be different from the current available stock.');
    }

    public function test_inventory_restock_validation_rejects_non_positive_quantity(): void
    {
        $product = Product::factory()->withInventory()->create();

        $response = $this->postJson("/api/v1/products/{$product->id}/inventory/restock", [
            'quantity' => 0,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed.',
            ])
            ->assertJsonStructure([
                'errors' => ['quantity'],
            ]);
    }

    public function test_admin_write_endpoints_are_rate_limited_with_consistent_error_shape(): void
    {
        $product = Product::factory()->withInventory()->create();

        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->postJson("/api/v1/products/{$product->id}/inventory/restock", [
                'quantity' => 0,
            ])->assertUnprocessable();
        }

        $response = $this->postJson("/api/v1/products/{$product->id}/inventory/restock", [
            'quantity' => 0,
        ]);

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
}
