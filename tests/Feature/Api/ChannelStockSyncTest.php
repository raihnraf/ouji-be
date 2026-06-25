<?php

namespace Tests\Feature\Api;

use App\Enums\ChannelName;
use App\Jobs\SyncChannelStockJob;
use App\Models\ChannelStock;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

class ChannelStockSyncTest extends AdminApiTestCase
{
    use RefreshDatabase;

    public function test_inventory_change_dispatches_sync_jobs_for_all_configured_channels(): void
    {
        Queue::fake();

        $product = Product::factory()->withInventory()->create();

        ChannelStock::factory()->for($product)->create(['channel_name' => ChannelName::Shopee->value]);
        ChannelStock::factory()->for($product)->create(['channel_name' => ChannelName::Tokopedia->value]);
        ChannelStock::factory()->for($product)->create(['channel_name' => ChannelName::Tiktok->value]);

        $this->postJson("/api/v1/products/{$product->id}/inventory/restock", [
            'quantity' => 12,
            'notes' => 'Flash sale replenishment',
        ])->assertOk();

        Queue::assertPushed(SyncChannelStockJob::class, 3);
        Queue::assertPushed(SyncChannelStockJob::class, fn (SyncChannelStockJob $job): bool => $job->targetStock === 12);
    }

    public function test_manual_channel_sync_updates_state_and_creates_success_log(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 18])->create();
        $channelStock = ChannelStock::factory()->for($product)->create([
            'channel_name' => ChannelName::Shopee->value,
            'stock' => 0,
        ]);

        $response = $this->postJson("/api/v1/products/{$product->id}/channel-stocks/{$channelStock->id}/sync");

        $response
            ->assertStatus(202)
            ->assertJsonPath('data.channel_stock_id', $channelStock->id)
            ->assertJsonPath('data.target_stock', 18);

        $this->assertDatabaseHas('channel_stocks', [
            'id' => $channelStock->id,
            'stock' => 18,
            'last_sync_status' => 'success',
        ]);

        $this->assertDatabaseHas('sync_logs', [
            'product_id' => $product->id,
            'channel_name' => ChannelName::Shopee->value,
            'requested_stock' => 18,
            'response_status' => 'success',
        ]);
    }

    public function test_manual_channel_sync_can_simulate_failure_without_changing_channel_stock(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 18])->create();
        $channelStock = ChannelStock::factory()->for($product)->create([
            'channel_name' => ChannelName::Tokopedia->value,
            'stock' => 4,
        ]);

        $this->postJson("/api/v1/products/{$product->id}/channel-stocks/{$channelStock->id}/sync", [
            'simulate_failure' => true,
        ])->assertStatus(202);

        $this->assertDatabaseHas('channel_stocks', [
            'id' => $channelStock->id,
            'stock' => 4,
            'last_sync_status' => 'failed',
        ]);

        $this->assertDatabaseHas('sync_logs', [
            'product_id' => $product->id,
            'channel_name' => ChannelName::Tokopedia->value,
            'requested_stock' => 18,
            'response_status' => 'failed',
        ]);
    }

    public function test_sync_rerun_is_idempotent_for_channel_stock_state(): void
    {
        $product = Product::factory()->withInventory(['available_stock' => 22])->create();
        $channelStock = ChannelStock::factory()->for($product)->create([
            'channel_name' => ChannelName::Tiktok->value,
            'stock' => 22,
        ]);

        $this->postJson("/api/v1/products/{$product->id}/channel-stocks/{$channelStock->id}/sync")
            ->assertStatus(202);

        $this->postJson("/api/v1/products/{$product->id}/channel-stocks/{$channelStock->id}/sync")
            ->assertStatus(202);

        $this->assertDatabaseHas('channel_stocks', [
            'id' => $channelStock->id,
            'stock' => 22,
            'last_sync_status' => 'success',
        ]);

        $this->assertDatabaseCount('sync_logs', 2);
    }

    public function test_product_sync_endpoint_dispatches_all_channel_stocks(): void
    {
        Queue::fake();

        $product = Product::factory()->withInventory(['available_stock' => 7])->create();

        ChannelStock::factory()->for($product)->create(['channel_name' => ChannelName::Shopee->value]);
        ChannelStock::factory()->for($product)->create(['channel_name' => ChannelName::Tokopedia->value]);

        $response = $this->postJson("/api/v1/products/{$product->id}/channel-stocks/sync");

        $response
            ->assertStatus(202)
            ->assertJsonPath('data.dispatched_count', 2)
            ->assertJsonPath('data.target_stock', 7);

        Queue::assertPushed(SyncChannelStockJob::class, 2);
    }
}
