<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;

class OrderInvoiceService
{
    public function issueForProcessedOrder(Order $order): Invoice
    {
        $processedAt = $order->processed_at ?? now();
        $orderedAt = $order->ordered_at ?? $processedAt;

        return Invoice::query()->firstOrCreate(
            ['order_id' => $order->id],
            [
                'invoice_number' => sprintf('INV-%s-%06d', $orderedAt->format('Ymd'), $order->id),
                'status' => 'paid',
                'total_amount' => $order->total_amount,
                'issued_at' => $processedAt,
                'paid_at' => $processedAt,
            ],
        );
    }
}
