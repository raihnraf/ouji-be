<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(
        private readonly ReportCacheService $reportCacheService,
    ) {}

    public function create(array $attributes): Product
    {
        $product = DB::transaction(function () use ($attributes): Product {
            $product = Product::query()->create($attributes);
            $product->inventory()->create([
                'available_stock' => 0,
                'reserved_stock' => 0,
                'safety_stock' => 0,
            ]);

            return $product->load('inventory');
        });

        $this->reportCacheService->invalidate();

        return $product;
    }
}
