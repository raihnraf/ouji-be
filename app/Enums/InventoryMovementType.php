<?php

namespace App\Enums;

enum InventoryMovementType: string
{
    case Restock = 'restock';
    case Adjustment = 'adjustment';
    case BatchSync = 'batch_sync';
    case OrderDeduction = 'order_deduction';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
