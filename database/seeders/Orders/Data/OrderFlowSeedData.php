<?php

namespace Database\Seeders\Orders\Data;

use App\Enums\ChannelName;
use App\Enums\InventoryMovementType;
use App\Models\Batch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;

class OrderFlowSeedData
{
    /**
     * @param  array<string, Product>  $products
     * @return array<string, array<string, mixed>>
     */
    public static function webhookDefinitions(array $products): array
    {
        $processedShopeeAt = Carbon::parse('2026-06-14 10:15:00');
        $processedTokopediaAt = Carbon::parse('2026-06-18 14:20:00');
        $processedTiktokAt = Carbon::parse('2026-06-23 19:10:00');

        return [
            'shopee_processed' => [
                'channel' => ChannelName::Shopee,
                'event_type' => 'order.created',
                'external_event_id' => 'shopee-evt-20260614-00127',
                'payload' => [
                    'signature' => 'seed-shopee-signature',
                    'order' => [
                        'external_order_id' => 'SPX-250614-00127',
                        'buyer_username' => 'nadia.putri',
                        'customer_name' => 'Nadia Putri',
                        'ordered_at' => $processedShopeeAt->toIso8601String(),
                        'total_amount' => 557300,
                        'item_list' => [
                            [
                                'model_sku' => $products['arfum']->sku,
                                'model_quantity' => 4,
                                'model_original_price' => (float) $products['arfum']->price,
                            ],
                            [
                                'model_sku' => $products['spray']->sku,
                                'model_quantity' => 3,
                                'model_original_price' => (float) $products['spray']->price,
                            ],
                        ],
                    ],
                ],
                'processing_status' => 'processed',
                'received_at' => $processedShopeeAt,
                'processed_at' => $processedShopeeAt->copy()->addMinutes(2),
            ],
            'tokopedia_processed' => [
                'channel' => ChannelName::Tokopedia,
                'event_type' => 'order.created',
                'external_event_id' => 'tokopedia-evt-20260618-00981',
                'payload' => [
                    'signature' => 'seed-tokopedia-signature',
                    'order' => [
                        'external_order_id' => 'TKP-250618-00981',
                        'buyer_name' => 'Bima Saputra',
                        'ordered_at' => $processedTokopediaAt->toIso8601String(),
                        'total_amount' => 352200,
                        'products' => [
                            [
                                'sku' => $products['kapod']->sku,
                                'quantity' => 3,
                                'price' => (float) $products['kapod']->price,
                            ],
                            [
                                'sku' => $products['dish']->sku,
                                'quantity' => 5,
                                'price' => (float) $products['dish']->price,
                            ],
                        ],
                    ],
                ],
                'processing_status' => 'processed',
                'received_at' => $processedTokopediaAt,
                'processed_at' => $processedTokopediaAt->copy()->addMinutes(4),
            ],
            'tiktok_processed' => [
                'channel' => ChannelName::Tiktok,
                'event_type' => 'order.created',
                'external_event_id' => 'tiktok-evt-20260623-00452',
                'payload' => [
                    'signature' => 'seed-tiktok-signature',
                    'order' => [
                        'external_order_id' => 'TTS-250623-00452',
                        'recipient_name' => 'Sari Wulandari',
                        'ordered_at' => $processedTiktokAt->toIso8601String(),
                        'total_amount' => 1070700,
                        'line_items' => [
                            [
                                'seller_sku' => $products['arfum']->sku,
                                'quantity' => 6,
                                'sale_price' => (float) $products['arfum']->price,
                            ],
                            [
                                'seller_sku' => $products['kapod']->sku,
                                'quantity' => 7,
                                'sale_price' => (float) $products['kapod']->price,
                            ],
                        ],
                    ],
                ],
                'processing_status' => 'processed',
                'received_at' => $processedTiktokAt,
                'processed_at' => $processedTiktokAt->copy()->addMinutes(3),
            ],
            'shopee_rejected' => [
                'channel' => ChannelName::Shopee,
                'event_type' => 'order.created',
                'external_event_id' => 'shopee-evt-20260624-00088',
                'payload' => [
                    'signature' => 'seed-shopee-rejected',
                    'order' => [
                        'external_order_id' => 'SPX-250624-00088',
                        'buyer_username' => 'rizki.h',
                        'ordered_at' => '2026-06-24T09:05:00+07:00',
                        'total_amount' => 399000,
                        'item_list' => [
                            [
                                'model_sku' => 'UNKNOWN-SKU-001',
                                'model_quantity' => 5,
                                'model_original_price' => 79800,
                            ],
                        ],
                    ],
                ],
                'processing_status' => 'rejected',
                'received_at' => Carbon::parse('2026-06-24 09:05:00'),
                'processed_at' => Carbon::parse('2026-06-24 09:06:00'),
            ],
            'tokopedia_failed' => [
                'channel' => ChannelName::Tokopedia,
                'event_type' => 'order.created',
                'external_event_id' => 'tokopedia-evt-20260625-00114',
                'payload' => [
                    'signature' => 'seed-tokopedia-failed',
                    'order' => [
                        'external_order_id' => 'TKP-250625-00114',
                        'buyer_name' => 'Yoga Kurniawan',
                        'ordered_at' => '2026-06-25T11:40:00+07:00',
                        'total_amount' => 778000,
                        'products' => [
                            [
                                'sku' => $products['disinfect']->sku,
                                'quantity' => 20,
                                'price' => (float) $products['disinfect']->price,
                            ],
                        ],
                    ],
                ],
                'processing_status' => 'failed',
                'received_at' => Carbon::parse('2026-06-25 11:40:00'),
                'processed_at' => Carbon::parse('2026-06-25 11:45:00'),
            ],
            'tiktok_received' => [
                'channel' => ChannelName::Tiktok,
                'event_type' => 'order.created',
                'external_event_id' => 'tiktok-evt-20260626-00009',
                'payload' => [
                    'signature' => 'seed-tiktok-received',
                    'order' => [
                        'external_order_id' => 'TTS-250626-00009',
                        'recipient_name' => 'Lina Maharani',
                        'ordered_at' => '2026-06-26T08:25:00+07:00',
                        'total_amount' => 65900,
                        'line_items' => [
                            [
                                'seller_sku' => $products['spray']->sku,
                                'quantity' => 1,
                                'sale_price' => (float) $products['spray']->price,
                            ],
                        ],
                    ],
                ],
                'processing_status' => 'received',
                'received_at' => Carbon::parse('2026-06-26 08:25:00'),
                'processed_at' => null,
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function orderDefinitions(): array
    {
        return [
            'shopee_processed' => [
                'channel' => ChannelName::Shopee,
                'external_order_id' => 'SPX-250614-00127',
                'customer_name' => 'Nadia Putri',
                'ordered_at' => Carbon::parse('2026-06-14 10:15:00'),
                'processed_at' => Carbon::parse('2026-06-14 10:17:00'),
                'webhook_event_key' => 'shopee_processed',
                'items' => [
                    ['product_key' => 'arfum', 'qty' => 4],
                    ['product_key' => 'spray', 'qty' => 3],
                ],
            ],
            'tokopedia_processed' => [
                'channel' => ChannelName::Tokopedia,
                'external_order_id' => 'TKP-250618-00981',
                'customer_name' => 'Bima Saputra',
                'ordered_at' => Carbon::parse('2026-06-18 14:20:00'),
                'processed_at' => Carbon::parse('2026-06-18 14:24:00'),
                'webhook_event_key' => 'tokopedia_processed',
                'items' => [
                    ['product_key' => 'kapod', 'qty' => 3],
                    ['product_key' => 'dish', 'qty' => 5],
                ],
            ],
            'tiktok_processed' => [
                'channel' => ChannelName::Tiktok,
                'external_order_id' => 'TTS-250623-00452',
                'customer_name' => 'Sari Wulandari',
                'ordered_at' => Carbon::parse('2026-06-23 19:10:00'),
                'processed_at' => Carbon::parse('2026-06-23 19:13:00'),
                'webhook_event_key' => 'tiktok_processed',
                'items' => [
                    ['product_key' => 'arfum', 'qty' => 6],
                    ['product_key' => 'kapod', 'qty' => 7],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{order_key: string, product_key: string, batch_product_key: string, batch_key: string, allocated_qty: int}>
     */
    public static function batchAllocationDefinitions(): array
    {
        return [
            ['order_key' => 'shopee_processed', 'product_key' => 'arfum', 'batch_product_key' => 'arfum', 'batch_key' => 'soon', 'allocated_qty' => 4],
            ['order_key' => 'tokopedia_processed', 'product_key' => 'kapod', 'batch_product_key' => 'kapod', 'batch_key' => 'soon', 'allocated_qty' => 3],
            ['order_key' => 'tiktok_processed', 'product_key' => 'arfum', 'batch_product_key' => 'arfum', 'batch_key' => 'soon', 'allocated_qty' => 6],
            ['order_key' => 'tiktok_processed', 'product_key' => 'kapod', 'batch_product_key' => 'kapod', 'batch_key' => 'soon', 'allocated_qty' => 3],
            ['order_key' => 'tiktok_processed', 'product_key' => 'kapod', 'batch_product_key' => 'kapod', 'batch_key' => 'near_expiry', 'allocated_qty' => 4],
        ];
    }

    /**
     * @param  array<string, Product>  $products
     * @param  array<string, array<string, Batch>>  $batches
     * @param  array<string, array{order: Order, items: array<string, OrderItem>}>  $orders
     * @return array<int, array{created_at: string, data: array<string, mixed>}>
     */
    public static function inventoryMovements(array $products, array $batches, array $orders): array
    {
        return [
            [
                'created_at' => '2026-05-28 09:00:00',
                'data' => [
                    'product_id' => $products['arfum']->id,
                    'batch_id' => $batches['arfum']['soon']->id,
                    'reference_type' => 'batch',
                    'reference_id' => $batches['arfum']['soon']->id,
                    'movement_type' => InventoryMovementType::BatchSync->value,
                    'qty' => 14,
                    'before_stock' => 0,
                    'after_stock' => 14,
                    'notes' => 'Inventory synchronized from batch stock totals.',
                ],
            ],
            [
                'created_at' => '2026-06-05 09:15:00',
                'data' => [
                    'product_id' => $products['arfum']->id,
                    'batch_id' => $batches['arfum']['mid']->id,
                    'reference_type' => 'batch',
                    'reference_id' => $batches['arfum']['mid']->id,
                    'movement_type' => InventoryMovementType::BatchSync->value,
                    'qty' => 88,
                    'before_stock' => 14,
                    'after_stock' => 102,
                    'notes' => 'Inventory synchronized from batch stock totals.',
                ],
            ],
            [
                'created_at' => '2026-06-12 11:00:00',
                'data' => [
                    'product_id' => $products['arfum']->id,
                    'batch_id' => $batches['arfum']['long']->id,
                    'reference_type' => 'batch',
                    'reference_id' => $batches['arfum']['long']->id,
                    'movement_type' => InventoryMovementType::BatchSync->value,
                    'qty' => 50,
                    'before_stock' => 102,
                    'after_stock' => 152,
                    'notes' => 'Inventory synchronized from batch stock totals.',
                ],
            ],
            [
                'created_at' => '2026-06-14 10:17:00',
                'data' => [
                    'product_id' => $products['arfum']->id,
                    'batch_id' => $batches['arfum']['soon']->id,
                    'reference_type' => 'order_item',
                    'reference_id' => $orders['shopee_processed']['items'][$products['arfum']->sku]->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -4,
                    'before_stock' => 14,
                    'after_stock' => 10,
                    'notes' => 'Batch stock allocated during order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-14 10:18:00',
                'data' => [
                    'product_id' => $products['arfum']->id,
                    'batch_id' => null,
                    'reference_type' => 'order',
                    'reference_id' => $orders['shopee_processed']['order']->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -4,
                    'before_stock' => 152,
                    'after_stock' => 148,
                    'notes' => 'Stock deducted from marketplace order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-23 19:12:00',
                'data' => [
                    'product_id' => $products['arfum']->id,
                    'batch_id' => $batches['arfum']['soon']->id,
                    'reference_type' => 'order_item',
                    'reference_id' => $orders['tiktok_processed']['items'][$products['arfum']->sku]->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -6,
                    'before_stock' => 10,
                    'after_stock' => 4,
                    'notes' => 'Batch stock allocated during order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-23 19:13:00',
                'data' => [
                    'product_id' => $products['arfum']->id,
                    'batch_id' => null,
                    'reference_type' => 'order',
                    'reference_id' => $orders['tiktok_processed']['order']->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -6,
                    'before_stock' => 148,
                    'after_stock' => 142,
                    'notes' => 'Stock deducted from marketplace order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-01 08:40:00',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => $batches['kapod']['soon']->id,
                    'reference_type' => 'batch',
                    'reference_id' => $batches['kapod']['soon']->id,
                    'movement_type' => InventoryMovementType::BatchSync->value,
                    'qty' => 6,
                    'before_stock' => 0,
                    'after_stock' => 6,
                    'notes' => 'Inventory synchronized from batch stock totals.',
                ],
            ],
            [
                'created_at' => '2026-06-07 13:25:00',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => $batches['kapod']['near_expiry']->id,
                    'reference_type' => 'batch',
                    'reference_id' => $batches['kapod']['near_expiry']->id,
                    'movement_type' => InventoryMovementType::BatchSync->value,
                    'qty' => 22,
                    'before_stock' => 6,
                    'after_stock' => 28,
                    'notes' => 'Inventory synchronized from batch stock totals.',
                ],
            ],
            [
                'created_at' => '2026-06-11 15:10:00',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => $batches['kapod']['long']->id,
                    'reference_type' => 'batch',
                    'reference_id' => $batches['kapod']['long']->id,
                    'movement_type' => InventoryMovementType::BatchSync->value,
                    'qty' => 30,
                    'before_stock' => 28,
                    'after_stock' => 58,
                    'notes' => 'Inventory synchronized from batch stock totals.',
                ],
            ],
            [
                'created_at' => '2026-06-18 14:23:00',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => $batches['kapod']['soon']->id,
                    'reference_type' => 'order_item',
                    'reference_id' => $orders['tokopedia_processed']['items'][$products['kapod']->sku]->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -3,
                    'before_stock' => 6,
                    'after_stock' => 3,
                    'notes' => 'Batch stock allocated during order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-18 14:24:00',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => null,
                    'reference_type' => 'order',
                    'reference_id' => $orders['tokopedia_processed']['order']->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -3,
                    'before_stock' => 58,
                    'after_stock' => 55,
                    'notes' => 'Stock deducted from marketplace order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-23 19:12:30',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => $batches['kapod']['soon']->id,
                    'reference_type' => 'order_item',
                    'reference_id' => $orders['tiktok_processed']['items'][$products['kapod']->sku]->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -3,
                    'before_stock' => 3,
                    'after_stock' => 0,
                    'notes' => 'Batch stock allocated during order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-23 19:12:45',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => $batches['kapod']['near_expiry']->id,
                    'reference_type' => 'order_item',
                    'reference_id' => $orders['tiktok_processed']['items'][$products['kapod']->sku]->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -4,
                    'before_stock' => 22,
                    'after_stock' => 18,
                    'notes' => 'Batch stock allocated during order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-23 19:13:00',
                'data' => [
                    'product_id' => $products['kapod']->id,
                    'batch_id' => null,
                    'reference_type' => 'order',
                    'reference_id' => $orders['tiktok_processed']['order']->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -7,
                    'before_stock' => 55,
                    'after_stock' => 48,
                    'notes' => 'Stock deducted from marketplace order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-10 09:10:00',
                'data' => [
                    'product_id' => $products['spray']->id,
                    'batch_id' => null,
                    'reference_type' => 'goods_receipt',
                    'reference_id' => 61001,
                    'movement_type' => InventoryMovementType::Restock->value,
                    'qty' => 70,
                    'before_stock' => 0,
                    'after_stock' => 70,
                    'notes' => 'Inbound from regular monthly production receipt.',
                ],
            ],
            [
                'created_at' => '2026-06-14 10:18:30',
                'data' => [
                    'product_id' => $products['spray']->id,
                    'batch_id' => null,
                    'reference_type' => 'order',
                    'reference_id' => $orders['shopee_processed']['order']->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -3,
                    'before_stock' => 70,
                    'after_stock' => 67,
                    'notes' => 'Stock deducted from marketplace order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-13 08:20:00',
                'data' => [
                    'product_id' => $products['dish']->id,
                    'batch_id' => null,
                    'reference_type' => 'goods_receipt',
                    'reference_id' => 61002,
                    'movement_type' => InventoryMovementType::Restock->value,
                    'qty' => 28,
                    'before_stock' => 0,
                    'after_stock' => 28,
                    'notes' => 'Restock dari gudang pusat untuk campaign payday.',
                ],
            ],
            [
                'created_at' => '2026-06-18 14:24:30',
                'data' => [
                    'product_id' => $products['dish']->id,
                    'batch_id' => null,
                    'reference_type' => 'order',
                    'reference_id' => $orders['tokopedia_processed']['order']->id,
                    'movement_type' => InventoryMovementType::OrderDeduction->value,
                    'qty' => -5,
                    'before_stock' => 28,
                    'after_stock' => 23,
                    'notes' => 'Stock deducted from marketplace order processing.',
                ],
            ],
            [
                'created_at' => '2026-06-15 11:30:00',
                'data' => [
                    'product_id' => $products['disinfect']->id,
                    'batch_id' => null,
                    'reference_type' => 'goods_receipt',
                    'reference_id' => 61003,
                    'movement_type' => InventoryMovementType::Restock->value,
                    'qty' => 20,
                    'before_stock' => 0,
                    'after_stock' => 20,
                    'notes' => 'Restock promo bundling akhir bulan.',
                ],
            ],
            [
                'created_at' => '2026-06-21 16:10:00',
                'data' => [
                    'product_id' => $products['disinfect']->id,
                    'batch_id' => null,
                    'reference_type' => 'stock_opname',
                    'reference_id' => 71003,
                    'movement_type' => InventoryMovementType::Adjustment->value,
                    'qty' => -12,
                    'before_stock' => 20,
                    'after_stock' => 8,
                    'notes' => 'Adjustment setelah audit kerusakan kemasan.',
                ],
            ],
            [
                'created_at' => '2026-06-04 10:00:00',
                'data' => [
                    'product_id' => $products['bottle']->id,
                    'batch_id' => null,
                    'reference_type' => 'goods_receipt',
                    'reference_id' => 61004,
                    'movement_type' => InventoryMovementType::Restock->value,
                    'qty' => 12,
                    'before_stock' => 0,
                    'after_stock' => 12,
                    'notes' => 'Inbound terakhir sebelum SKU dihentikan.',
                ],
            ],
            [
                'created_at' => '2026-06-12 09:45:00',
                'data' => [
                    'product_id' => $products['bottle']->id,
                    'batch_id' => null,
                    'reference_type' => 'stock_opname',
                    'reference_id' => 71004,
                    'movement_type' => InventoryMovementType::Adjustment->value,
                    'qty' => -12,
                    'before_stock' => 12,
                    'after_stock' => 0,
                    'notes' => 'Produk dihentikan dan sisa stok dikembalikan ke principal.',
                ],
            ],
        ];
    }
}
