<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AdjustInventoryRequest;
use App\Http\Requests\Api\V1\InventoryIndexRequest;
use App\Http\Requests\Api\V1\InventoryMovementIndexRequest;
use App\Http\Requests\Api\V1\RestockInventoryRequest;
use App\Http\Resources\Api\V1\InventoryMovementResource;
use App\Http\Resources\Api\V1\InventoryResource;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class InventoryController extends Controller
{
    public function index(InventoryIndexRequest $request): JsonResponse
    {
        $inventories = Inventory::query()
            ->with('product')
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->value();

                $query->whereHas('product', function (Builder $builder) use ($search): void {
                    $builder
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%");
                });
            })
            ->tap(fn (Builder $query) => $this->applySorting($query, $request->string('sort')->value() ?: '-updated_at'))
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ApiResponse::success([
            'inventories' => $inventories->getCollection()->map(fn (Inventory $inventory): array => InventoryResource::make($inventory)->resolve())->all(),
        ], 'Inventories retrieved successfully.', meta: [
            'pagination' => $this->paginationMeta($inventories),
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        return ApiResponse::success([
            'inventory' => InventoryResource::make($product->inventory()->with('product')->firstOrFail())->resolve(),
        ], 'Inventory retrieved successfully.');
    }

    public function movements(InventoryMovementIndexRequest $request): JsonResponse
    {
        $movements = InventoryMovement::query()
            ->with('product')
            ->when($request->filled('product_id'), fn (Builder $query): Builder => $query->where('product_id', $request->integer('product_id')))
            ->when($request->filled('movement_type'), fn (Builder $query): Builder => $query->where('movement_type', $request->string('movement_type')->value()))
            ->when($request->filled('reference_type'), fn (Builder $query): Builder => $query->where('reference_type', $request->string('reference_type')->value()))
            ->tap(fn (Builder $query) => $this->applyMovementSorting($query, $request->string('sort')->value() ?: '-created_at'))
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ApiResponse::success([
            'inventory_movements' => $movements->getCollection()->map(fn (InventoryMovement $movement): array => InventoryMovementResource::make($movement)->resolve())->all(),
        ], 'Inventory movements retrieved successfully.', meta: [
            'pagination' => $this->paginationMeta($movements),
        ]);
    }

    public function restock(RestockInventoryRequest $request, Product $product, InventoryService $inventoryService): JsonResponse
    {
        $result = $inventoryService->restock(
            $product,
            $request->integer('quantity'),
            $request->string('notes')->value() ?: null,
        );

        return ApiResponse::success([
            'inventory' => InventoryResource::make($result['inventory'])->resolve(),
            'movement' => InventoryMovementResource::make($result['movement'])->resolve(),
        ], 'Inventory restocked successfully.');
    }

    public function adjust(AdjustInventoryRequest $request, Product $product, InventoryService $inventoryService): JsonResponse
    {
        $result = $inventoryService->adjust(
            $product,
            $request->integer('available_stock'),
            $request->string('notes')->value() ?: null,
        );

        return ApiResponse::success([
            'inventory' => InventoryResource::make($result['inventory'])->resolve(),
            'movement' => InventoryMovementResource::make($result['movement'])->resolve(),
        ], 'Inventory adjusted successfully.');
    }

    private function applySorting(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $query->orderBy($column, $direction);
    }

    private function applyMovementSorting(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $query->orderBy($column, $direction);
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
