<?php

namespace Tests\Feature\Api;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductCrudTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_product_can_be_created_with_default_inventory(): void
    {
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Ouji Floor Cleaner',
            'sku' => 'OUJI-FLOOR-CLEANER',
            'brand' => 'Ouji Seiyaku',
            'description' => 'Floor cleaner for phase 2 API test.',
            'price' => 45500,
            'status' => ProductStatus::Active->value,
        ]);

        $response
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Product created successfully.',
                'data' => [
                    'product' => [
                        'name' => 'Ouji Floor Cleaner',
                        'sku' => 'OUJI-FLOOR-CLEANER',
                        'brand' => 'Ouji Seiyaku',
                        'status' => ProductStatus::Active->value,
                        'inventory' => [
                            'available_stock' => 0,
                            'reserved_stock' => 0,
                            'safety_stock' => 0,
                        ],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'sku' => 'OUJI-FLOOR-CLEANER',
            'status' => ProductStatus::Active->value,
        ]);

        $this->assertDatabaseHas('inventories', [
            'product_id' => Product::query()->where('sku', 'OUJI-FLOOR-CLEANER')->value('id'),
            'available_stock' => 0,
        ]);
    }

    public function test_product_list_supports_filters_sorting_and_pagination_meta(): void
    {
        Product::factory()->withInventory()->create([
            'name' => 'Alpha Capsule',
            'sku' => 'SKU-ALPHA',
            'brand' => 'Ouji',
            'price' => 20000,
            'status' => ProductStatus::Active->value,
        ]);

        Product::factory()->withInventory()->create([
            'name' => 'Beta Capsule',
            'sku' => 'SKU-BETA',
            'brand' => 'Ouji',
            'price' => 10000,
            'status' => ProductStatus::Active->value,
        ]);

        Product::factory()->withInventory()->create([
            'name' => 'Gamma Capsule',
            'sku' => 'SKU-GAMMA',
            'brand' => 'Ouji',
            'price' => 30000,
            'status' => ProductStatus::Inactive->value,
        ]);

        $response = $this->getJson('/api/v1/products?status=active&search=Capsule&sort=price&per_page=2');

        $response
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.per_page', 2)
            ->assertJsonCount(2, 'data.products')
            ->assertJsonPath('data.products.0.sku', 'SKU-BETA')
            ->assertJsonPath('data.products.1.sku', 'SKU-ALPHA');
    }

    public function test_product_can_be_updated(): void
    {
        $product = Product::factory()->withInventory()->create([
            'status' => ProductStatus::Inactive->value,
        ]);

        $response = $this->patchJson("/api/v1/products/{$product->id}", [
            'name' => 'Updated Product Name',
            'status' => ProductStatus::Active->value,
            'price' => 99000,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.product.name', 'Updated Product Name')
            ->assertJsonPath('data.product.status', ProductStatus::Active->value)
            ->assertJsonPath('data.product.price', '99000.00');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name',
            'status' => ProductStatus::Active->value,
        ]);
    }

    public function test_product_can_be_deleted_when_it_has_no_dependent_history(): void
    {
        $product = Product::factory()->withInventory()->create();

        $response = $this->deleteJson("/api/v1/products/{$product->id}");

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Product deleted successfully.',
                'data' => [],
            ]);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_delete_is_rejected_when_inventory_history_exists(): void
    {
        $product = Product::factory()->withInventory()->create();

        $this->postJson("/api/v1/products/{$product->id}/inventory/restock", [
            'quantity' => 10,
            'notes' => 'Initial stock',
        ])->assertOk();

        $response = $this->deleteJson("/api/v1/products/{$product->id}");

        $response
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Product cannot be deleted while it has inventory, channel stock, or movement history.',
            ]);
    }

    public function test_product_store_validation_uses_consistent_error_shape(): void
    {
        $response = $this->postJson('/api/v1/products', [
            'name' => '',
            'sku' => '',
            'brand' => '',
            'price' => -1,
            'status' => 'unknown',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed.',
            ])
            ->assertJsonStructure([
                'errors' => ['name', 'sku', 'brand', 'price', 'status'],
            ]);
    }
}
