<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SyncLogIndexRequest;
use App\Http\Resources\Api\V1\SyncLogResource;
use App\Models\SyncLog;
use App\Support\ApiResponse;
use App\Support\PaginationTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class SyncLogController extends Controller
{
    use PaginationTrait;

    public function index(SyncLogIndexRequest $request): JsonResponse
    {
        $syncLogs = SyncLog::query()
            ->with('product:id,name,sku')
            ->when($request->filled('product_id'), fn (Builder $query): Builder => $query->where('product_id', $request->integer('product_id')))
            ->when($request->filled('channel'), fn (Builder $query): Builder => $query->where('channel_name', $request->string('channel')->value()))
            ->when($request->filled('response_status'), fn (Builder $query): Builder => $query->where('response_status', $request->string('response_status')->value()))
            ->when($request->filled('synced_from'), fn (Builder $query): Builder => $query->where('synced_at', '>=', $request->date('synced_from')->startOfDay()))
            ->when($request->filled('synced_to'), fn (Builder $query): Builder => $query->where('synced_at', '<=', $request->date('synced_to')->endOfDay()))
            ->tap(fn (Builder $query) => $this->applySorting($query, $request->string('sort')->value() ?: '-synced_at'))
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ApiResponse::success([
            'sync_logs' => SyncLogResource::collection($syncLogs->getCollection()),
        ], 'Sync logs retrieved successfully.', meta: [
            'pagination' => $this->paginationMeta($syncLogs),
        ]);
    }

    public function show(SyncLog $syncLog): JsonResponse
    {
        return ApiResponse::success([
            'sync_log' => SyncLogResource::make($syncLog->load('product:id,name,sku')),
        ], 'Sync log retrieved successfully.');
    }
}
