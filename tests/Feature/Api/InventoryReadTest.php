<?php

namespace Tests\Feature\Api;

use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class InventoryReadTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_inventory_index_returns_paginated_inventory_with_product_context(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 12])->create([
            'name' => 'Inventory Demo',
            'sku' => 'INV-READ-001',
        ]);

        $this->getJson('/api/v1/inventories?search=INV-READ-001')
            ->assertOk()
            ->assertJsonPath('data.inventories.0.product_id', $product->id)
            ->assertJsonPath('data.inventories.0.product.sku', 'INV-READ-001')
            ->assertJsonPath('data.inventories.0.available_stock', 12)
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public function test_inventory_show_returns_inventory_by_product_id(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 8, 'safety_stock' => 2])->create();

        $this->getJson("/api/v1/inventories/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.inventory.product_id', $product->id)
            ->assertJsonPath('data.inventory.available_stock', 8)
            ->assertJsonPath('data.inventory.safety_stock', 2);
    }

    public function test_inventory_movements_index_returns_audit_log_entries(): void
    {
        $product = Product::factory()->withInventory()->create([
            'sku' => 'INV-MOVE-001',
        ]);

        InventoryMovement::query()->create([
            'product_id' => $product->id,
            'reference_type' => 'manual',
            'reference_id' => null,
            'movement_type' => InventoryMovementType::Restock->value,
            'qty' => 5,
            'before_stock' => 0,
            'after_stock' => 5,
            'notes' => 'Seeded movement.',
        ]);

        $this->getJson("/api/v1/inventory-movements?product_id={$product->id}")
            ->assertOk()
            ->assertJsonPath('data.inventory_movements.0.product.sku', 'INV-MOVE-001')
            ->assertJsonPath('data.inventory_movements.0.movement_type', InventoryMovementType::Restock->value)
            ->assertJsonPath('data.inventory_movements.0.qty', 5)
            ->assertJsonPath('meta.pagination.total', 1);
    }
}
