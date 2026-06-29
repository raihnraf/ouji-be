<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ChannelName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\OrderIndexRequest;
use App\Http\Requests\Api\V1\StoreManualOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Services\OrderIngestionService;
use App\Services\OrderProcessingService;
use App\Support\ApiResponse;
use App\Support\PaginationTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    use PaginationTrait;

    public function index(OrderIndexRequest $request): JsonResponse
    {
        $orders = Order::query()
            ->with('invoice')
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->value();

                $query->where(function (Builder $builder) use ($search): void {
                    $builder
                        ->where('order_ref', 'like', "%{$search}%")
                        ->orWhere('external_order_id', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('channel'), fn (Builder $query): Builder => $query->forChannel($request->string('channel')->value()))
            ->when($request->filled('status'), fn (Builder $query): Builder => $query->forStatus($request->string('status')->value()))
            ->when($request->filled('ordered_from'), fn (Builder $query): Builder => $query->orderedFrom($request->date('ordered_from')->startOfDay()))
            ->when($request->filled('ordered_to'), fn (Builder $query): Builder => $query->orderedTo($request->date('ordered_to')->endOfDay()))
            ->tap(fn (Builder $query) => $this->applySorting($query, $request->string('sort')->value() ?: '-ordered_at'))
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ApiResponse::success([
            'orders' => OrderResource::collection($orders->getCollection()),
        ], 'Orders retrieved successfully.', meta: [
            'pagination' => $this->paginationMeta($orders),
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        return ApiResponse::success([
            'order' => OrderResource::make($order->load(['invoice', 'items.product'])),
        ], 'Order retrieved successfully.');
    }

    public function storeManual(
        StoreManualOrderRequest $request,
        OrderIngestionService $orderIngestionService,
        OrderProcessingService $orderProcessingService,
    ): JsonResponse {
        $channel = ChannelName::from($request->string('channel')->value());
        $payload = [
            'event_type' => 'manual.order.created',
            'external_event_id' => $request->string('external_event_id')->value() ?: 'manual-'.Str::uuid()->toString(),
            'order' => [
                'external_order_id' => $request->string('external_order_id')->value(),
                'customer_name' => $request->string('customer_name')->value() ?: null,
                'ordered_at' => $request->date('ordered_at')->toIso8601String(),
                'total_amount' => $request->input('total_amount'),
                'items' => $request->input('items', []),
            ],
        ];

        $result = $orderIngestionService->ingest($channel, $payload, dispatch: false);
        $order = $orderProcessingService->processWebhookEvent($result['webhook_event']->id);

        return ApiResponse::success([
            'order' => OrderResource::make($order?->loadMissing(['invoice', 'items.product'])),
        ], $result['duplicate'] ? 'Manual order already processed.' : 'Manual order processed successfully.', $result['duplicate'] ? 200 : 201);
    }
}
