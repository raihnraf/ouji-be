<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ChannelName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrderWebhookRequest;
use App\Services\OrderIngestionService;
use App\Services\WebhookSignatureValidator;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderWebhookController extends Controller
{
    public function store(
        StoreOrderWebhookRequest $request,
        string $channel,
        OrderIngestionService $orderIngestionService,
        WebhookSignatureValidator $webhookSignatureValidator,
    ): JsonResponse {
        $channelName = ChannelName::from($channel);
        $payload = Arr::except($request->validated(), ['channel']);

        if (! $webhookSignatureValidator->passes(
            $channelName,
            $payload,
            $request->header('X-Webhook-Signature') ?: $request->header('X-Hub-Signature-256'),
        )) {
            try {
                $orderIngestionService->recordRejected($channelName, $payload, 'invalid_signature');
            } catch (Throwable $exception) {
                Log::warning('Failed to persist rejected webhook event.', [
                    'channel' => $channelName->value,
                    'reason' => 'invalid_signature',
                    'exception' => $exception->getMessage(),
                ]);
            }

            Log::warning('Rejected webhook due to invalid signature.', [
                'channel' => $channelName->value,
                'event_type' => $payload['event_type'] ?? null,
                'external_event_id' => $payload['external_event_id'] ?? null,
            ]);

            return ApiResponse::error('Invalid webhook signature.', 401);
        }

        $result = $orderIngestionService->ingest($channelName, $payload);
        $webhookEvent = $result['webhook_event'];

        return ApiResponse::success([
            'webhook_event' => [
                'id' => $webhookEvent->id,
                'channel' => $webhookEvent->channel,
                'event_type' => $webhookEvent->event_type,
                'external_event_id' => $webhookEvent->external_event_id,
                'processing_status' => $webhookEvent->processing_status,
                'duplicate' => $result['duplicate'],
            ],
        ], $result['duplicate'] ? 'Webhook event already received.' : 'Webhook event received successfully.');
    }
}
