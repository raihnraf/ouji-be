<?php

namespace App\Services;

use App\Enums\BatchStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryReportService
{
    public function __construct(
        private readonly ReportCacheService $reportCacheService,
    ) {}

    public function summary(array $filters): array
    {
        $this->refreshExpiredBatchStatuses();

        return $this->reportCacheService->remember('inventory-summary', $filters, function () use ($filters): array {
            $perPage = (int) ($filters['per_page'] ?? 15);
            $baseQuery = $this->inventoryBaseQuery($filters);

            $summary = (clone $baseQuery)
                ->selectRaw('COUNT(products.id) as total_products, COALESCE(SUM(inventories.available_stock), 0) as total_available_stock, COALESCE(SUM(inventories.reserved_stock), 0) as total_reserved_stock, COALESCE(SUM(CASE WHEN EXISTS (SELECT 1 FROM batches WHERE batches.product_id = products.id) THEN 1 ELSE 0 END), 0) as tracked_with_batches')
                ->first();

            $listQuery = (clone $baseQuery)
                ->select([
                    'products.id as product_id',
                    'products.name',
                    'products.sku',
                    'products.brand',
                    'products.status',
                    'inventories.available_stock',
                    'inventories.reserved_stock',
                    'inventories.safety_stock',
                    'inventories.updated_at',
                ])
                ->selectRaw('(SELECT COUNT(*) FROM batches WHERE batches.product_id = products.id AND batches.status = ?) as active_batch_count', [BatchStatus::Active->value])
                ->selectRaw('(SELECT COALESCE(SUM(available_qty), 0) FROM batches WHERE batches.product_id = products.id AND batches.status = ?) as sellable_batch_qty', [BatchStatus::Active->value]);

            $this->applyInventorySorting($listQuery, $filters['sort'] ?? '-available_stock');
            $products = $listQuery->paginate($perPage)->withQueryString();

            return [
                'summary' => [
                    'total_products' => (int) ($summary->total_products ?? 0),
                    'total_available_stock' => (int) ($summary->total_available_stock ?? 0),
                    'total_reserved_stock' => (int) ($summary->total_reserved_stock ?? 0),
                    'tracked_with_batches' => (int) ($summary->tracked_with_batches ?? 0),
                ],
                'products' => array_map(fn ($row): array => [
                    'product_id' => (int) $row->product_id,
                    'name' => $row->name,
                    'sku' => $row->sku,
                    'brand' => $row->brand,
                    'status' => $row->status,
                    'available_stock' => (int) $row->available_stock,
                    'reserved_stock' => (int) $row->reserved_stock,
                    'safety_stock' => (int) $row->safety_stock,
                    'active_batch_count' => (int) $row->active_batch_count,
                    'sellable_batch_qty' => (int) $row->sellable_batch_qty,
                    'low_stock' => (int) $row->available_stock <= (int) $row->safety_stock,
                    'updated_at' => $row->updated_at,
                ], $products->items()),
                'pagination' => $this->paginationMeta($products),
                'cached' => true,
            ];
        });
    }

    public function lowStock(array $filters): array
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $threshold = $filters['threshold'] ?? null;
        $triggerLevelExpression = 'CASE WHEN ? IS NULL THEN inventories.safety_stock ELSE ? END';
        $shortageQuantityExpression = "CASE WHEN ({$triggerLevelExpression} - inventories.available_stock) > 0 THEN ({$triggerLevelExpression} - inventories.available_stock) ELSE 0 END";

        $query = DB::table('products')
            ->join('inventories', 'inventories.product_id', '=', 'products.id')
            ->select([
                'products.id as product_id',
                'products.name',
                'products.sku',
                'products.brand',
                'inventories.available_stock',
                'inventories.safety_stock',
            ])
            ->selectRaw("{$triggerLevelExpression} as trigger_level", [$threshold, $threshold])
            ->selectRaw("{$shortageQuantityExpression} as shortage_qty", [$threshold, $threshold, $threshold, $threshold])
            ->when($threshold === null, fn (Builder $builder) => $builder->whereColumn('inventories.available_stock', '<=', 'inventories.safety_stock'))
            ->when($threshold !== null, fn (Builder $builder) => $builder->where('inventories.available_stock', '<=', (int) $threshold));

        $this->applyLowStockSorting($query, $filters['sort'] ?? '-shortage_qty');
        $products = $query->paginate($perPage)->withQueryString();

        return [
            'threshold' => $threshold === null ? 'safety_stock' : (int) $threshold,
            'products' => array_map(fn ($row): array => [
                'product_id' => (int) $row->product_id,
                'name' => $row->name,
                'sku' => $row->sku,
                'brand' => $row->brand,
                'available_stock' => (int) $row->available_stock,
                'safety_stock' => (int) $row->safety_stock,
                'trigger_level' => (int) $row->trigger_level,
                'shortage_qty' => (int) $row->shortage_qty,
            ], $products->items()),
            'pagination' => $this->paginationMeta($products),
        ];
    }

    public function nearExpiry(array $filters): array
    {
        $this->refreshExpiredBatchStatuses();

        $perPage = (int) ($filters['per_page'] ?? 15);
        $days = (int) ($filters['days'] ?? 30);
        $endDate = today()->addDays($days);

        $query = DB::table('batches')
            ->join('products', 'products.id', '=', 'batches.product_id')
            ->whereDate('batches.expiry_date', '>=', today())
            ->whereDate('batches.expiry_date', '<=', $endDate)
            ->where('batches.available_qty', '>', 0)
            ->select([
                'batches.id as batch_id',
                'batches.batch_number',
                'batches.expiry_date',
                'batches.available_qty',
                'batches.status',
                'products.id as product_id',
                'products.name',
                'products.sku',
                'products.brand',
            ]);

        $this->applyNearExpirySorting($query, $filters['sort'] ?? 'expiry_date');
        $batches = $query->paginate($perPage)->withQueryString();

        return [
            'days' => $days,
            'batches' => array_map(fn ($row): array => [
                'batch_id' => (int) $row->batch_id,
                'product_id' => (int) $row->product_id,
                'name' => $row->name,
                'sku' => $row->sku,
                'brand' => $row->brand,
                'batch_number' => $row->batch_number,
                'expiry_date' => $row->expiry_date,
                'available_qty' => (int) $row->available_qty,
                'status' => $row->status,
                'expires_in_days' => today()->diffInDays(Carbon::parse($row->expiry_date)),
            ], $batches->items()),
            'pagination' => $this->paginationMeta($batches),
        ];
    }

    private function inventoryBaseQuery(array $filters): Builder
    {
        return DB::table('products')
            ->join('inventories', 'inventories.product_id', '=', 'products.id')
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $search = $filters['search'];

                $query->where(function (Builder $builder) use ($search): void {
                    $builder
                        ->where('products.name', 'like', "%{$search}%")
                        ->orWhere('products.sku', 'like', "%{$search}%")
                        ->orWhere('products.brand', 'like', "%{$search}%");
                });
            })
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('products.status', $filters['status']));
    }

    private function applyInventorySorting(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $sortableColumns = [
            'name' => 'products.name',
            'available_stock' => 'inventories.available_stock',
            'updated_at' => 'inventories.updated_at',
        ];

        $query->orderBy($sortableColumns[$column], $direction);
    }

    private function applyLowStockSorting(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $sortableColumns = [
            'shortage_qty' => 'shortage_qty',
            'name' => 'products.name',
            'available_stock' => 'inventories.available_stock',
        ];

        $query->orderBy($sortableColumns[$column], $direction);
    }

    private function applyNearExpirySorting(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $sortableColumns = [
            'expiry_date' => 'batches.expiry_date',
            'available_qty' => 'batches.available_qty',
            'name' => 'products.name',
        ];

        $query->orderBy($sortableColumns[$column], $direction);
    }

    private function refreshExpiredBatchStatuses(): void
    {
        DB::table('batches')
            ->whereDate('expiry_date', '<', today())
            ->update(['status' => BatchStatus::Expired->value]);
    }

    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
