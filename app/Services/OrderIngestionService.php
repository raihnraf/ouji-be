<?php

namespace App\Services;

use App\Enums\ChannelName;
use App\Jobs\ProcessIncomingOrderJob;
use App\Models\WebhookEvent;
use Illuminate\Database\QueryException;

class OrderIngestionService
{
    public function ingest(ChannelName $channel, array $payload, bool $dispatch = true): array
    {
        $checksum = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        try {
            $webhookEvent = WebhookEvent::query()->create([
                'channel' => $channel->value,
                'event_type' => (string) $payload['event_type'],
                'external_event_id' => (string) $payload['external_event_id'],
                'payload' => $payload,
                'payload_checksum' => $checksum,
                'processing_status' => 'received',
                'received_at' => now(),
            ]);
        } catch (QueryException $exception) {
            if (! $this->isDuplicateEvent($exception)) {
                throw $exception;
            }

            $webhookEvent = WebhookEvent::query()
                ->where('channel', $channel->value)
                ->where('external_event_id', (string) $payload['external_event_id'])
                ->firstOrFail();

            return [
                'webhook_event' => $webhookEvent,
                'duplicate' => true,
            ];
        }

        if ($dispatch) {
            ProcessIncomingOrderJob::dispatch($webhookEvent->id)->afterCommit();
        }

        return [
            'webhook_event' => $webhookEvent,
            'duplicate' => false,
        ];
    }

    private function isDuplicateEvent(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'Duplicate entry')
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }
}
