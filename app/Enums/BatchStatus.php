<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Active = 'active';
    case Depleted = 'depleted';
    case Expired = 'expired';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
