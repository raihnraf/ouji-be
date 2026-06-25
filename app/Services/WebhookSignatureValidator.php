<?php

namespace App\Services;

use App\Enums\ChannelName;

class WebhookSignatureValidator
{
    public function passes(ChannelName $channel, array $payload, ?string $headerSignature = null): bool
    {
        $secret = $this->secret($channel);

        if ($secret === null) {
            return true;
        }

        $providedSignature = $this->resolveProvidedSignature($payload, $headerSignature);

        if ($providedSignature === null) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', json_encode($this->payloadForSigning($payload), JSON_THROW_ON_ERROR), $secret);

        return hash_equals($expectedSignature, $providedSignature);
    }

    private function payloadForSigning(array $payload): array
    {
        unset($payload['signature']);

        return $payload;
    }

    private function resolveProvidedSignature(array $payload, ?string $headerSignature): ?string
    {
        if (is_string($headerSignature) && $headerSignature !== '') {
            return $headerSignature;
        }

        $payloadSignature = $payload['signature'] ?? null;

        return is_string($payloadSignature) && $payloadSignature !== '' ? $payloadSignature : null;
    }

    private function secret(ChannelName $channel): ?string
    {
        $secret = config("services.marketplace_webhooks.{$channel->value}.secret");

        return is_string($secret) && $secret !== '' ? $secret : null;
    }
}
