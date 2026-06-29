<?php

namespace App\Services;

use App\Enums\ChannelName;
use App\Jobs\ProcessIncomingOrderJob;
use App\Models\WebhookEvent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class OrderIngestionService
{
    public function ingest(ChannelName $channel, array $payload, bool $dispatch = true): array
    {
        $checksum = $this->payloadChecksum($payload);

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

    public function recordRejected(ChannelName $channel, array $payload, string $reason): WebhookEvent
    {
        $payloadWithMeta = $payload;
        $payloadWithMeta['_meta'] = array_filter([
            ...((is_array($payloadWithMeta['_meta'] ?? null)) ? $payloadWithMeta['_meta'] : []),
            'rejection_reason' => $reason,
            'original_external_event_id' => $payload['external_event_id'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return WebhookEvent::query()->create([
            'channel' => $channel->value,
            'event_type' => $this->rejectedEventType($payload),
            'external_event_id' => $this->rejectedExternalEventId($payload),
            'payload' => $payloadWithMeta,
            'payload_checksum' => $this->payloadChecksum($payloadWithMeta),
            'processing_status' => 'rejected',
            'received_at' => now(),
            'processed_at' => now(),
        ]);
    }

    private function isDuplicateEvent(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'Duplicate entry')
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }

    private function payloadChecksum(array $payload): string
    {
        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function rejectedEventType(array $payload): string
    {
        $eventType = trim((string) ($payload['event_type'] ?? ''));

        return $eventType !== ''
            ? substr($eventType, 0, 100)
            : 'invalid_webhook';
    }

    private function rejectedExternalEventId(array $payload): string
    {
        $original = trim((string) ($payload['external_event_id'] ?? ''));
        $normalized = $original !== ''
            ? preg_replace('/[^A-Za-z0-9._-]+/', '-', $original) ?? 'missing'
            : 'missing';
        $suffix = (string) Str::lower((string) Str::ulid());
        $prefix = 'rejected:';
        $separator = ':';
        $maxBaseLength = 150 - strlen($prefix) - strlen($separator) - strlen($suffix);
        $base = substr($normalized, 0, max($maxBaseLength, 1));

        return $prefix.$base.$separator.$suffix;
    }
}
