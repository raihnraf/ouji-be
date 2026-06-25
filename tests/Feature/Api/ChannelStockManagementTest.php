<?php

namespace Tests\Feature\Api;

use App\Enums\ChannelName;
use App\Models\ChannelStock;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ChannelStockManagementTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_channel_stock_can_be_created_and_listed_for_a_product(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 14])->create();

        $createResponse = $this->postJson("/api/v1/products/{$product->id}/channel-stocks", [
            'channel_name' => ChannelName::Shopee->value,
            'channel_product_id' => 'SHOP-001',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.channel_stock.channel_name', ChannelName::Shopee->value)
            ->assertJsonPath('data.channel_stock.channel_product_id', 'SHOP-001')
            ->assertJsonPath('data.channel_stock.stock', 14);

        $listResponse = $this->getJson("/api/v1/products/{$product->id}/channel-stocks");

        $listResponse
            ->assertOk()
            ->assertJsonCount(1, 'data.channel_stocks')
            ->assertJsonPath('data.channel_stocks.0.channel_name', ChannelName::Shopee->value);
    }

    public function test_channel_stock_can_be_updated_and_deleted(): void
    {
        $product = Product::factory()->withInventory()->create();
        $channelStock = ChannelStock::factory()->for($product)->create([
            'channel_name' => ChannelName::Shopee->value,
            'channel_product_id' => 'SHOP-001',
        ]);

        $updateResponse = $this->patchJson("/api/v1/products/{$product->id}/channel-stocks/{$channelStock->id}", [
            'channel_name' => ChannelName::Tokopedia->value,
            'channel_product_id' => 'TOKO-001',
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.channel_stock.channel_name', ChannelName::Tokopedia->value)
            ->assertJsonPath('data.channel_stock.channel_product_id', 'TOKO-001');

        $this->deleteJson("/api/v1/products/{$product->id}/channel-stocks/{$channelStock->id}")
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Channel stock deleted successfully.',
                'data' => [],
            ]);

        $this->assertDatabaseMissing('channel_stocks', ['id' => $channelStock->id]);
    }

    public function test_duplicate_channel_name_for_same_product_is_rejected(): void
    {
        $product = Product::factory()->withInventory()->create();

        ChannelStock::factory()->for($product)->create([
            'channel_name' => ChannelName::Shopee->value,
        ]);

        $response = $this->postJson("/api/v1/products/{$product->id}/channel-stocks", [
            'channel_name' => ChannelName::Shopee->value,
            'channel_product_id' => 'SHOP-002',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed.',
            ])
            ->assertJsonStructure([
                'errors' => ['channel_name'],
            ]);
    }
}
