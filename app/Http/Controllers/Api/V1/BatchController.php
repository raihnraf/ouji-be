<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBatchRequest;
use App\Http\Requests\Api\V1\UpdateBatchRequest;
use App\Http\Resources\Api\V1\BatchResource;
use App\Models\Batch;
use App\Models\Product;
use App\Services\BatchService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BatchController extends Controller
{
    public function index(Product $product, BatchService $batchService): JsonResponse
    {
        $batchService->markExpiredBatches($product->id);

        return ApiResponse::success([
            'batches' => BatchResource::collection($product->batches()->orderBy('expiry_date')->orderBy('production_date')->get())->resolve(),
        ], 'Batches retrieved successfully.');
    }

    public function store(StoreBatchRequest $request, Product $product, BatchService $batchService): JsonResponse
    {
        $batch = $batchService->create($product, $request->validated());

        return ApiResponse::success([
            'batch' => BatchResource::make($batch)->resolve(),
        ], 'Batch created successfully.', 201);
    }

    public function show(Product $product, Batch $batch): JsonResponse
    {
        return ApiResponse::success([
            'batch' => BatchResource::make($batch)->resolve(),
        ], 'Batch retrieved successfully.');
    }

    public function update(UpdateBatchRequest $request, Product $product, Batch $batch, BatchService $batchService): JsonResponse
    {
        $batch = $batchService->update($product, $batch, $request->validated());

        return ApiResponse::success([
            'batch' => BatchResource::make($batch)->resolve(),
        ], 'Batch updated successfully.');
    }
}
