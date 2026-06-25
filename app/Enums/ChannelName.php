<?php

namespace App\Enums;

enum ChannelName: string
{
    case Shopee = 'shopee';
    case Tokopedia = 'tokopedia';
    case Tiktok = 'tiktok';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
