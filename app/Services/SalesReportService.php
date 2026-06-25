<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SalesReportService
{
    public function __construct(
        private readonly ReportCacheService $reportCacheService,
    ) {}

    public function summary(array $filters): array
    {
        return $this->reportCacheService->remember('sales-summary', $filters, function () use ($filters): array {
            $dateFrom = isset($filters['from_date'])
                ? Carbon::parse($filters['from_date'])->startOfDay()
                : now()->startOfMonth()->startOfDay();
            $dateTo = isset($filters['to_date'])
                ? Carbon::parse($filters['to_date'])->endOfDay()
                : now()->endOfDay();
            $perPage = (int) ($filters['per_page'] ?? 15);

            $ordersBase = Order::query()
                ->where('status', 'processed')
                ->whereBetween('ordered_at', [$dateFrom, $dateTo])
                ->when(isset($filters['channel']), fn ($query) => $query->where('channel', $filters['channel']));

            $summary = (clone $ordersBase)
                ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_revenue')
                ->first();

            $unitsSummary = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', '=', 'processed')
                ->whereBetween('orders.ordered_at', [$dateFrom, $dateTo])
                ->when(isset($filters['channel']), fn (Builder $query) => $query->where('orders.channel', $filters['channel']))
                ->selectRaw('COALESCE(SUM(order_items.qty), 0) as total_units_sold')
                ->first();

            $channelBreakdown = (clone $ordersBase)
                ->selectRaw('channel, COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_revenue')
                ->groupBy('channel')
                ->orderBy('channel')
                ->get()
                ->map(fn ($row): array => [
                    'channel' => $row->channel,
                    'total_orders' => (int) $row->total_orders,
                    'total_revenue' => number_format((float) $row->total_revenue, 2, '.', ''),
                ])
                ->all();

            $productAggregates = $this->productAggregateQuery($dateFrom, $dateTo, $filters);
            $this->applySalesSorting($productAggregates, $filters['sort'] ?? '-revenue');

            $products = $productAggregates->paginate($perPage)->withQueryString();

            return [
                'summary' => [
                    'from_date' => $dateFrom->toDateString(),
                    'to_date' => $dateTo->toDateString(),
                    'channel' => $filters['channel'] ?? null,
                    'total_orders' => (int) ($summary->total_orders ?? 0),
                    'total_revenue' => number_format((float) ($summary->total_revenue ?? 0), 2, '.', ''),
                    'total_units_sold' => (int) ($unitsSummary->total_units_sold ?? 0),
                    'average_order_value' => (int) ($summary->total_orders ?? 0) > 0
                        ? number_format((float) $summary->total_revenue / (int) $summary->total_orders, 2, '.', '')
                        : number_format(0, 2, '.', ''),
                ],
                'channels' => $channelBreakdown,
                'products' => array_map(fn ($row): array => [
                    'product_id' => (int) $row->product_id,
                    'name' => $row->name,
                    'sku' => $row->sku,
                    'brand' => $row->brand,
                    'orders_count' => (int) $row->orders_count,
                    'units_sold' => (int) $row->units_sold,
                    'revenue' => number_format((float) $row->revenue, 2, '.', ''),
                ], $products->items()),
                'pagination' => $this->paginationMeta($products),
                'cached' => true,
            ];
        });
    }

    private function productAggregateQuery(Carbon $dateFrom, Carbon $dateTo, array $filters): Builder
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '=', 'processed')
            ->whereBetween('orders.ordered_at', [$dateFrom, $dateTo])
            ->when(isset($filters['channel']), fn (Builder $query) => $query->where('orders.channel', $filters['channel']))
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.brand')
            ->selectRaw('products.id as product_id, products.name, products.sku, products.brand, COUNT(DISTINCT orders.id) as orders_count, SUM(order_items.qty) as units_sold, SUM(order_items.subtotal) as revenue');
    }

    private function applySalesSorting(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $sortableColumns = [
            'revenue' => 'revenue',
            'units_sold' => 'units_sold',
            'orders_count' => 'orders_count',
            'name' => 'products.name',
        ];

        $query->orderBy($sortableColumns[$column], $direction);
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
