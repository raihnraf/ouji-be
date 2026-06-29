<?php

namespace Database\Seeders\Channels\Data;

use App\Enums\ChannelName;
use App\Models\Product;
use Illuminate\Support\Carbon;

class ChannelSyncSeedData
{
    /**
     * @return array<string, Carbon>
     */
    public static function syncBases(): array
    {
        return [
            ChannelName::Shopee->value => Carbon::parse('2026-06-26 09:30:00'),
            ChannelName::Tokopedia->value => Carbon::parse('2026-06-26 10:10:00'),
            ChannelName::Tiktok->value => Carbon::parse('2026-06-26 10:50:00'),
        ];
    }

    /**
     * @param  array<string, Product>  $products
     * @return array<int, array{product: Product, channel: ChannelName, requested_stock: int, response_message: string, synced_at: Carbon}>
     */
    public static function failedLogs(array $products): array
    {
        return [
            [
                'product' => $products['dish'],
                'channel' => ChannelName::Shopee,
                'requested_stock' => 23,
                'response_message' => 'Temporary rate limit from shopee sync endpoint.',
                'synced_at' => Carbon::parse('2026-06-24 20:40:00'),
            ],
            [
                'product' => $products['disinfect'],
                'channel' => ChannelName::Tiktok,
                'requested_stock' => 8,
                'response_message' => 'Marketplace API timeout during retry window.',
                'synced_at' => Carbon::parse('2026-06-25 17:05:00'),
            ],
        ];
    }
}
