<?php

namespace App\Support;

use Illuminate\Support\Arr;

final class WebhookEventPayload
{
    public static function externalOrderId(array $payload): ?string
    {
        foreach ([
            'order.external_order_id',
            'order.order_sn',
            'order.order_id',
        ] as $path) {
            $value = Arr::get($payload, $path);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    public static function sanitized(array $payload): array
    {
        return Arr::except($payload, ['signature']);
    }

    public static function preview(array $payload): array
    {
        $items = Arr::get($payload, 'order.items', Arr::get($payload, 'order.item_list', Arr::get($payload, 'order.products', Arr::get($payload, 'order.line_items', []))));

        return array_filter([
            'external_order_id' => self::externalOrderId($payload),
            'customer_name' => Arr::get($payload, 'order.customer_name', Arr::get($payload, 'order.buyer_username', Arr::get($payload, 'order.buyer_name', Arr::get($payload, 'order.recipient_name')))),
            'total_amount' => Arr::get($payload, 'order.total_amount'),
            'item_count' => is_array($items) ? count($items) : 0,
            'sku_preview' => is_array($items)
                ? collect($items)
                    ->map(fn (mixed $item): ?string => is_array($item)
                        ? Arr::get($item, 'sku', Arr::get($item, 'model_sku', Arr::get($item, 'seller_sku')))
                        : null)
                    ->filter(fn (?string $sku): bool => $sku !== null && $sku !== '')
                    ->take(3)
                    ->values()
                    ->all()
                : [],
        ], fn (mixed $value): bool => $value !== null && $value !== [] && $value !== '');
    }
}
