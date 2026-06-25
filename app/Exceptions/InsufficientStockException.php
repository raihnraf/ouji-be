<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(string $sku, int $requestedQty, int $availableStock)
    {
        parent::__construct("Insufficient stock for SKU [{$sku}]. Requested {$requestedQty}, available {$availableStock}.");
    }
}
