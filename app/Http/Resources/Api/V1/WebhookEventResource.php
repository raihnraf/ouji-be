<?php

namespace App\Http\Resources\Api\V1;

use App\Models\WebhookEvent;
use App\Support\WebhookEventPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WebhookEvent */
class WebhookEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'channel' => $this->channel,
            'event_type' => $this->event_type,
            'external_event_id' => $this->external_event_id,
            'processing_status' => $this->processing_status,
            'received_at' => $this->received_at?->toIso8601String(),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'payload_checksum' => $this->payload_checksum,
            'order_id' => $this->getAttribute('resolved_order_id'),
            'payload_preview' => WebhookEventPayload::preview($this->payload ?? []),
            'payload' => $this->when(
                $request->routeIs('api.v1.webhook-events.show'),
                fn (): array => WebhookEventPayload::sanitized($this->payload ?? []),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
