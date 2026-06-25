<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DispatchChannelSyncRequest;
use App\Http\Requests\Api\V1\StoreChannelStockRequest;
use App\Http\Requests\Api\V1\UpdateChannelStockRequest;
use App\Http\Resources\Api\V1\ChannelStockResource;
use App\Models\ChannelStock;
use App\Models\Product;
use App\Services\MarketplaceSyncService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ChannelStockController extends Controller
{
    public function index(Product $product): JsonResponse
    {
        $channelStocks = $product->channelStocks()->orderBy('channel_name')->get();

        return ApiResponse::success([
            'channel_stocks' => ChannelStockResource::collection($channelStocks)->resolve(),
        ], 'Channel stocks retrieved successfully.');
    }

    public function store(StoreChannelStockRequest $request, Product $product): JsonResponse
    {
        $channelStock = $product->channelStocks()->create([
            ...$request->validated(),
            'stock' => (int) $product->inventory()->value('available_stock'),
        ]);

        return ApiResponse::success([
            'channel_stock' => ChannelStockResource::make($channelStock)->resolve(),
        ], 'Channel stock created successfully.', 201);
    }

    public function show(Product $product, ChannelStock $channelStock): JsonResponse
    {
        return ApiResponse::success([
            'channel_stock' => ChannelStockResource::make($channelStock)->resolve(),
        ], 'Channel stock retrieved successfully.');
    }

    public function update(UpdateChannelStockRequest $request, Product $product, ChannelStock $channelStock): JsonResponse
    {
        $channelStock->fill($request->validated())->save();

        return ApiResponse::success([
            'channel_stock' => ChannelStockResource::make($channelStock->fresh())->resolve(),
        ], 'Channel stock updated successfully.');
    }

    public function destroy(Product $product, ChannelStock $channelStock): JsonResponse
    {
        $channelStock->delete();

        return ApiResponse::success([], 'Channel stock deleted successfully.');
    }

    public function syncAll(
        DispatchChannelSyncRequest $request,
        Product $product,
        MarketplaceSyncService $marketplaceSyncService,
    ): JsonResponse {
        $count = $marketplaceSyncService->dispatchProductSync(
            $product,
            $request->boolean('simulate_failure'),
        );

        if ($count === 0) {
            return ApiResponse::error(
                'No channel stocks are configured for this product.',
                422,
                ['channel_stocks' => ['Create at least one channel stock before dispatching sync.']],
            );
        }

        return ApiResponse::success([
            'dispatched_count' => $count,
            'target_stock' => (int) $product->inventory()->value('available_stock'),
        ], 'Channel stock sync dispatched successfully.', 202);
    }

    public function sync(
        DispatchChannelSyncRequest $request,
        Product $product,
        ChannelStock $channelStock,
        MarketplaceSyncService $marketplaceSyncService,
    ): JsonResponse {
        $marketplaceSyncService->dispatchChannelSync(
            $channelStock,
            (int) $product->inventory()->value('available_stock'),
            $request->boolean('simulate_failure'),
        );

        return ApiResponse::success([
            'channel_stock_id' => $channelStock->id,
            'target_stock' => (int) $product->inventory()->value('available_stock'),
        ], 'Channel stock sync dispatched successfully.', 202);
    }
}
