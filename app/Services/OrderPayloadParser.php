<?php

namespace App\Services;

use App\Enums\ChannelName;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class OrderPayloadParser
{
    public function parse(ChannelName $channel, array $payload): array
    {
        return match ($channel) {
            ChannelName::Shopee => $this->parseShopee($payload),
            ChannelName::Tokopedia => $this->parseTokopedia($payload),
            ChannelName::Tiktok => $this->parseTiktok($payload),
        };
    }

    private function parseShopee(array $payload): array
    {
        $items = Arr::get($payload, 'order.items', Arr::get($payload, 'order.item_list', []));

        return [
            'external_order_id' => (string) Arr::get($payload, 'order.external_order_id', Arr::get($payload, 'order.order_sn')),
            'customer_name' => Arr::get($payload, 'order.customer_name', Arr::get($payload, 'order.buyer_username')),
            'ordered_at' => Carbon::parse(Arr::get($payload, 'order.ordered_at', Arr::get($payload, 'order.create_time'))),
            'total_amount' => $this->normalizeTotalAmount($items, Arr::get($payload, 'order.total_amount')),
            'items' => array_map(fn (array $item): array => [
                'sku' => (string) Arr::get($item, 'sku', Arr::get($item, 'model_sku')),
                'qty' => (int) Arr::get($item, 'qty', Arr::get($item, 'model_quantity', 0)),
                'unit_price' => (float) Arr::get($item, 'unit_price', Arr::get($item, 'model_original_price', 0)),
            ], $items),
        ];
    }

    private function parseTokopedia(array $payload): array
    {
        $items = Arr::get($payload, 'order.items', Arr::get($payload, 'order.products', []));

        return [
            'external_order_id' => (string) Arr::get($payload, 'order.external_order_id', Arr::get($payload, 'order.order_id')),
            'customer_name' => Arr::get($payload, 'order.customer_name', Arr::get($payload, 'order.buyer_name')),
            'ordered_at' => Carbon::parse(Arr::get($payload, 'order.ordered_at', Arr::get($payload, 'order.order_time'))),
            'total_amount' => $this->normalizeTotalAmount($items, Arr::get($payload, 'order.total_amount')),
            'items' => array_map(fn (array $item): array => [
                'sku' => (string) Arr::get($item, 'sku'),
                'qty' => (int) Arr::get($item, 'qty', Arr::get($item, 'quantity', 0)),
                'unit_price' => (float) Arr::get($item, 'unit_price', Arr::get($item, 'price', 0)),
            ], $items),
        ];
    }

    private function parseTiktok(array $payload): array
    {
        $items = Arr::get($payload, 'order.items', Arr::get($payload, 'order.line_items', []));

        return [
            'external_order_id' => (string) Arr::get($payload, 'order.external_order_id', Arr::get($payload, 'order.order_id')),
            'customer_name' => Arr::get($payload, 'order.customer_name', Arr::get($payload, 'order.recipient_name')),
            'ordered_at' => Carbon::parse(Arr::get($payload, 'order.ordered_at', Arr::get($payload, 'order.create_time'))),
            'total_amount' => $this->normalizeTotalAmount($items, Arr::get($payload, 'order.total_amount')),
            'items' => array_map(fn (array $item): array => [
                'sku' => (string) Arr::get($item, 'sku', Arr::get($item, 'seller_sku')),
                'qty' => (int) Arr::get($item, 'qty', Arr::get($item, 'quantity', 0)),
                'unit_price' => (float) Arr::get($item, 'unit_price', Arr::get($item, 'sale_price', 0)),
            ], $items),
        ];
    }

    private function normalizeTotalAmount(array $items, mixed $providedTotal): float
    {
        if ($providedTotal !== null && $providedTotal !== '') {
            return (float) $providedTotal;
        }

        return (float) collect($items)->sum(function (array $item): float {
            $qty = (int) Arr::get($item, 'qty', Arr::get($item, 'quantity', Arr::get($item, 'model_quantity', 0)));
            $unitPrice = (float) Arr::get($item, 'unit_price', Arr::get($item, 'price', Arr::get($item, 'sale_price', Arr::get($item, 'model_original_price', 0))));

            return $qty * $unitPrice;
        });
    }

    public function generateOrderReference(ChannelName $channel, string $externalOrderId): string
    {
        return Str::upper($channel->value.'-'.$externalOrderId);
    }
}
