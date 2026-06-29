<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ChannelName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\WebhookEventIndexRequest;
use App\Http\Resources\Api\V1\WebhookEventResource;
use App\Models\Order;
use App\Models\WebhookEvent;
use App\Support\ApiResponse;
use App\Support\PaginationTrait;
use App\Support\WebhookEventPayload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class WebhookEventController extends Controller
{
    use PaginationTrait;

    public function index(WebhookEventIndexRequest $request): JsonResponse
    {
        $webhookEvents = WebhookEvent::query()
            ->when($request->filled('channel'), fn (Builder $query): Builder => $query->where('channel', $request->string('channel')->value()))
            ->when($request->filled('processing_status'), fn (Builder $query): Builder => $query->where('processing_status', $request->string('processing_status')->value()))
            ->when($request->filled('received_from'), fn (Builder $query): Builder => $query->where('received_at', '>=', $request->date('received_from')->startOfDay()))
            ->when($request->filled('received_to'), fn (Builder $query): Builder => $query->where('received_at', '<=', $request->date('received_to')->endOfDay()))
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->value();

                $query->where(function (Builder $builder) use ($search): void {
                    $builder
                        ->where('external_event_id', 'like', "%{$search}%")
                        ->orWhere('event_type', 'like', "%{$search}%")
                        ->orWhere('channel', 'like', "%{$search}%")
                        ->orWhere('payload_checksum', 'like', "%{$search}%")
                        ->orWhere('payload', 'like', "%{$search}%");
                });
            })
            ->tap(fn (Builder $query) => $this->applySorting($query, $request->string('sort')->value() ?: '-received_at'))
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        $this->attachResolvedOrderIds($webhookEvents->getCollection());

        return ApiResponse::success([
            'webhook_events' => WebhookEventResource::collection($webhookEvents->getCollection()),
        ], 'Webhook events retrieved successfully.', meta: [
            'pagination' => $this->paginationMeta($webhookEvents),
        ]);
    }

    public function show(WebhookEvent $webhookEvent): JsonResponse
    {
        $this->attachResolvedOrderIds(collect([$webhookEvent]));

        return ApiResponse::success([
            'webhook_event' => WebhookEventResource::make($webhookEvent),
        ], 'Webhook event retrieved successfully.');
    }

    private function attachResolvedOrderIds(Collection $webhookEvents): void
    {
        $pairs = $webhookEvents
            ->map(function (WebhookEvent $webhookEvent): ?array {
                $externalOrderId = WebhookEventPayload::externalOrderId($webhookEvent->payload ?? []);

                if ($externalOrderId === null) {
                    return null;
                }

                return [
                    'channel' => $webhookEvent->channel,
                    'external_order_id' => $externalOrderId,
                ];
            })
            ->filter()
            ->unique(fn (array $pair): string => $pair['channel'].'|'.$pair['external_order_id'])
            ->values();

        if ($pairs->isEmpty()) {
            return;
        }

        $ordersByKey = Order::query()
            ->where(function (Builder $query) use ($pairs): void {
                foreach ($pairs as $pair) {
                    $query->orWhere(function (Builder $builder) use ($pair): void {
                        $builder
                            ->where('channel', $pair['channel'])
                            ->where('external_order_id', $pair['external_order_id']);
                    });
                }
            })
            ->get(['id', 'channel', 'external_order_id'])
            ->mapWithKeys(fn (Order $order): array => [
                (($order->channel instanceof ChannelName) ? $order->channel->value : $order->channel).'|'.$order->external_order_id => $order->id,
            ]);

        $webhookEvents->each(function (WebhookEvent $webhookEvent) use ($ordersByKey): void {
            $externalOrderId = WebhookEventPayload::externalOrderId($webhookEvent->payload ?? []);
            $key = $externalOrderId === null ? null : $webhookEvent->channel.'|'.$externalOrderId;

            $webhookEvent->setAttribute('resolved_order_id', $key === null ? null : $ordersByKey->get($key));
        });
    }
}
