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
}
