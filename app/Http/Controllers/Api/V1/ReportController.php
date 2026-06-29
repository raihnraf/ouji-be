<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\InventorySummaryRequest;
use App\Http\Requests\Api\V1\LowStockReportRequest;
use App\Http\Requests\Api\V1\NearExpiryReportRequest;
use App\Http\Requests\Api\V1\SalesSummaryRequest;
use App\Services\InventoryReportService;
use App\Services\SalesReportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function salesSummary(SalesSummaryRequest $request, SalesReportService $salesReportService): JsonResponse
    {
        return ApiResponse::success(
            $salesReportService->summary($request->validated()),
            'Sales summary retrieved successfully.',
        );
    }

    public function inventorySummary(InventorySummaryRequest $request, InventoryReportService $inventoryReportService): JsonResponse
    {
        return ApiResponse::success(
            $inventoryReportService->summary($request->validated()),
            'Inventory summary retrieved successfully.',
        );
    }

    public function lowStock(LowStockReportRequest $request, InventoryReportService $inventoryReportService): JsonResponse
    {
        return ApiResponse::success(
            $inventoryReportService->lowStock($request->validated()),
            'Low stock report retrieved successfully.',
        );
    }

    public function nearExpiry(NearExpiryReportRequest $request, InventoryReportService $inventoryReportService): JsonResponse
    {
        return ApiResponse::success(
            $inventoryReportService->nearExpiry($request->validated()),
            'Near-expiry report retrieved successfully.',
        );
    }

    public function exportSalesSummary(SalesSummaryRequest $request, SalesReportService $salesReportService): Response
    {
        $report = $this->resolveFullReport(
            fn (array $filters): array => $salesReportService->summary($filters),
            $request->validated(),
        );

        return $this->downloadCsv(
            'sales-summary',
            ['from_date', 'to_date', 'channel', 'product_id', 'product_name', 'sku', 'brand', 'orders_count', 'units_sold', 'revenue'],
            array_map(fn (array $product): array => [
                $report['summary']['from_date'],
                $report['summary']['to_date'],
                $report['summary']['channel'] ?? 'all',
                $product['product_id'],
                $product['name'],
                $product['sku'],
                $product['brand'],
                $product['orders_count'],
                $product['units_sold'],
                $product['revenue'],
            ], $report['products']),
        );
    }

    public function exportInventorySummary(InventorySummaryRequest $request, InventoryReportService $inventoryReportService): Response
    {
        $report = $this->resolveFullReport(
            fn (array $filters): array => $inventoryReportService->summary($filters),
            $request->validated(),
        );

        return $this->downloadCsv(
            'inventory-summary',
            ['product_id', 'product_name', 'sku', 'brand', 'status', 'available_stock', 'reserved_stock', 'safety_stock', 'active_batch_count', 'sellable_batch_qty', 'low_stock', 'updated_at'],
            array_map(fn (array $product): array => [
                $product['product_id'],
                $product['name'],
                $product['sku'],
                $product['brand'],
                $product['status'],
                $product['available_stock'],
                $product['reserved_stock'],
                $product['safety_stock'],
                $product['active_batch_count'],
                $product['sellable_batch_qty'],
                $product['low_stock'],
                $product['updated_at'],
            ], $report['products']),
        );
    }

    public function exportLowStock(LowStockReportRequest $request, InventoryReportService $inventoryReportService): Response
    {
        $report = $this->resolveFullReport(
            fn (array $filters): array => $inventoryReportService->lowStock($filters),
            $request->validated(),
        );

        return $this->downloadCsv(
            'low-stock',
            ['threshold', 'product_id', 'product_name', 'sku', 'brand', 'available_stock', 'safety_stock', 'trigger_level', 'shortage_qty'],
            array_map(fn (array $product): array => [
                $report['threshold'],
                $product['product_id'],
                $product['name'],
                $product['sku'],
                $product['brand'],
                $product['available_stock'],
                $product['safety_stock'],
                $product['trigger_level'],
                $product['shortage_qty'],
            ], $report['products']),
        );
    }

    public function exportNearExpiry(NearExpiryReportRequest $request, InventoryReportService $inventoryReportService): Response
    {
        $report = $this->resolveFullReport(
            fn (array $filters): array => $inventoryReportService->nearExpiry($filters),
            $request->validated(),
        );

        return $this->downloadCsv(
            'near-expiry',
            ['days', 'batch_id', 'product_id', 'product_name', 'sku', 'brand', 'batch_number', 'expiry_date', 'available_qty', 'status', 'expires_in_days'],
            array_map(fn (array $batch): array => [
                $report['days'],
                $batch['batch_id'],
                $batch['product_id'],
                $batch['name'],
                $batch['sku'],
                $batch['brand'],
                $batch['batch_number'],
                $batch['expiry_date'],
                $batch['available_qty'],
                $batch['status'],
                $batch['expires_in_days'],
            ], $report['batches']),
        );
    }

    private function resolveFullReport(callable $resolver, array $filters): array
    {
        $report = $resolver([...$filters, 'per_page' => 1]);
        $total = (int) data_get($report, 'pagination.total', 0);

        if ($total <= 1) {
            return $report;
        }

        return $resolver([...$filters, 'per_page' => $total]);
    }

    private function downloadCsv(string $filenamePrefix, array $headers, array $rows): Response
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            abort(500, 'Unable to generate CSV export.');
        }

        fputcsv($handle, $headers);

        foreach ($rows as $row) {
            fputcsv($handle, array_map($this->normalizeCsvValue(...), $row));
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="%s-%s.csv"', $filenamePrefix, now()->format('Ymd_His')),
        ]);
    }

    private function normalizeCsvValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return $value === null ? '' : (string) $value;
    }
}
