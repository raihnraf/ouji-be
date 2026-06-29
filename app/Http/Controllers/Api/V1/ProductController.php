<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductIndexRequest;
use App\Http\Requests\Api\V1\StoreProductRequest;
use App\Http\Requests\Api\V1\UpdateProductRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\ReportCacheService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Support\PaginationTrait;

class ProductController extends Controller
{
    use PaginationTrait;
    public function index(ProductIndexRequest $request): JsonResponse
    {
        $products = Product::query()
            ->with('inventory')
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->value();

                $query->where(function (Builder $builder) use ($search): void {
                    $builder
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn (Builder $query): Builder => $query->forStatus($request->string('status')->value()))
            ->tap(fn (Builder $query) => $this->applySorting($query, $request->string('sort')->value() ?: '-created_at'))
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ApiResponse::success([
            'products' => ProductResource::collection($products->getCollection()),
        ], 'Products retrieved successfully.', meta: [
            'pagination' => $this->paginationMeta($products),
        ]);
    }

    public function store(StoreProductRequest $request, ProductService $productService): JsonResponse
    {
        $product = $productService->create($request->validated());

        return ApiResponse::success([
            'product' => ProductResource::make($product),
        ], 'Product created successfully.', 201);
    }

    public function show(Product $product): JsonResponse
    {
        return ApiResponse::success([
            'product' => ProductResource::make($product->load('inventory')),
        ], 'Product retrieved successfully.');
    }

    public function update(UpdateProductRequest $request, Product $product, ReportCacheService $reportCacheService): JsonResponse
    {
        $product->fill($request->validated())->save();

        $reportCacheService->invalidate();

        return ApiResponse::success([
            'product' => ProductResource::make($product->fresh()->load('inventory')),
        ], 'Product updated successfully.');
    }

    public function destroy(Product $product, ReportCacheService $reportCacheService): JsonResponse
    {
        $product->load('inventory');

        $hasInventoryOnHand = $product->inventory !== null
            && ((int) $product->inventory->available_stock > 0
                || (int) $product->inventory->reserved_stock > 0
                || (int) $product->inventory->safety_stock > 0);

        if ($hasInventoryOnHand || $product->inventoryMovements()->exists() || $product->channelStocks()->exists()) {
            return ApiResponse::error(
                'Product cannot be deleted while it has inventory, channel stock, or movement history.',
                422,
                ['product' => ['Clear inventory and dependent records before deleting the product.']],
            );
        }

        $product->delete();

        $reportCacheService->invalidate();

        return ApiResponse::success([], 'Product deleted successfully.');
    }
}
