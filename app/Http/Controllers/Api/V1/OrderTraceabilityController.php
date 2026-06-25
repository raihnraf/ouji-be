<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BatchAllocationResource;
use App\Models\Order;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrderTraceabilityController extends Controller
{
    public function show(Order $order): JsonResponse
    {
        $order->load(['items.product', 'items.batchAllocations.batch']);

        return ApiResponse::success([
            'order' => [
                'id' => (int) $order->id,
                'order_ref' => $order->order_ref,
                'channel' => $order->channel,
                'external_order_id' => $order->external_order_id,
                'status' => $order->status,
                'ordered_at' => $order->ordered_at?->toIso8601String(),
                'items' => $order->items->map(fn ($item): array => [
                    'id' => (int) $item->id,
                    'product_id' => (int) $item->product_id,
                    'product_name' => $item->product?->name,
                    'sku' => $item->sku,
                    'qty' => (int) $item->qty,
                    'batch_allocations' => BatchAllocationResource::collection($item->batchAllocations)->resolve(),
                ])->all(),
            ],
        ], 'Order traceability retrieved successfully.');
    }
}
