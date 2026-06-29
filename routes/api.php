<?php

use App\Enums\ChannelName;
use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\BatchController;
use App\Http\Controllers\Api\V1\ChannelStockController;
use App\Http\Controllers\Api\V1\HealthCheckController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OrderTraceabilityController;
use App\Http\Controllers\Api\V1\OrderWebhookController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SyncLogController;
use App\Http\Controllers\Api\V1\WebhookEventController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthCheckController::class)->name('api.health');

Route::prefix('v1')->group(function (): void {
    Route::post('admin/login', [AuthTokenController::class, 'store'])
        ->middleware('throttle:admin-login')
        ->name('api.v1.admin.login');

    Route::post('webhooks/{channel}/orders', [OrderWebhookController::class, 'store'])
        ->middleware('throttle:webhooks')
        ->whereIn('channel', ChannelName::values())
        ->name('api.v1.webhooks.orders.store');

    Route::middleware(['auth:sanctum', 'admin'])->group(function (): void {
        Route::delete('admin/tokens/current', [AuthTokenController::class, 'destroy'])
            ->middleware('throttle:admin-writes')
            ->name('api.v1.admin.logout');

        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        Route::get('products', [ProductController::class, 'index']);
        Route::post('products', [ProductController::class, 'store'])
            ->middleware('throttle:admin-writes');
        Route::get('products/{product}', [ProductController::class, 'show']);
        Route::patch('products/{product}', [ProductController::class, 'update'])
            ->middleware('throttle:admin-writes');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->middleware('throttle:admin-writes');

        Route::get('inventories', [InventoryController::class, 'index'])
            ->name('api.v1.inventories.index');
        Route::get('inventories/{product}', [InventoryController::class, 'show'])
            ->name('api.v1.inventories.show');
        Route::get('inventory-movements', [InventoryController::class, 'movements'])
            ->name('api.v1.inventory-movements.index');
        Route::post('products/{product}/inventory/restock', [InventoryController::class, 'restock'])
            ->middleware('throttle:admin-writes')
            ->name('api.v1.products.inventory.restock');
        Route::post('products/{product}/inventory/adjust', [InventoryController::class, 'adjust'])
            ->middleware('throttle:admin-writes')
            ->name('api.v1.products.inventory.adjust');

        Route::post('orders/manual', [OrderController::class, 'storeManual'])
            ->middleware('throttle:admin-writes')
            ->name('api.v1.orders.manual.store');
        Route::get('orders', [OrderController::class, 'index'])
            ->name('api.v1.orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])
            ->name('api.v1.orders.show');
        Route::get('orders/{order}/traceability', [OrderTraceabilityController::class, 'show'])
            ->name('api.v1.orders.traceability.show');
        Route::get('webhook-events', [WebhookEventController::class, 'index'])
            ->name('api.v1.webhook-events.index');
        Route::get('webhook-events/{webhookEvent}', [WebhookEventController::class, 'show'])
            ->name('api.v1.webhook-events.show');
        Route::get('sync-logs', [SyncLogController::class, 'index'])
            ->name('api.v1.sync-logs.index');
        Route::get('sync-logs/{syncLog}', [SyncLogController::class, 'show'])
            ->name('api.v1.sync-logs.show');
        Route::get('reports/sales-summary', [ReportController::class, 'salesSummary'])
            ->name('api.v1.reports.sales-summary');
        Route::get('reports/sales-summary/export', [ReportController::class, 'exportSalesSummary'])
            ->name('api.v1.reports.sales-summary.export');
        Route::get('reports/inventory-summary', [ReportController::class, 'inventorySummary'])
            ->name('api.v1.reports.inventory-summary');
        Route::get('reports/inventory-summary/export', [ReportController::class, 'exportInventorySummary'])
            ->name('api.v1.reports.inventory-summary.export');
        Route::get('reports/low-stock', [ReportController::class, 'lowStock'])
            ->name('api.v1.reports.low-stock');
        Route::get('reports/low-stock/export', [ReportController::class, 'exportLowStock'])
            ->name('api.v1.reports.low-stock.export');
        Route::get('reports/near-expiry', [ReportController::class, 'nearExpiry'])
            ->name('api.v1.reports.near-expiry');
        Route::get('reports/near-expiry/export', [ReportController::class, 'exportNearExpiry'])
            ->name('api.v1.reports.near-expiry.export');

        Route::scopeBindings()->group(function (): void {
            Route::get('products/{product}/batches', [BatchController::class, 'index'])
                ->name('api.v1.products.batches.index');
            Route::post('products/{product}/batches', [BatchController::class, 'store'])
                ->middleware('throttle:admin-writes')
                ->name('api.v1.products.batches.store');
            Route::get('products/{product}/batches/{batch}', [BatchController::class, 'show'])
                ->name('api.v1.products.batches.show');
            Route::patch('products/{product}/batches/{batch}', [BatchController::class, 'update'])
                ->middleware('throttle:admin-writes')
                ->name('api.v1.products.batches.update');

            Route::get('products/{product}/channel-stocks', [ChannelStockController::class, 'index'])
                ->name('api.v1.products.channel-stocks.index');
            Route::post('products/{product}/channel-stocks', [ChannelStockController::class, 'store'])
                ->middleware('throttle:admin-writes')
                ->name('api.v1.products.channel-stocks.store');
            Route::post('products/{product}/channel-stocks/sync', [ChannelStockController::class, 'syncAll'])
                ->middleware('throttle:admin-writes')
                ->name('api.v1.products.channel-stocks.sync-all');
            Route::get('products/{product}/channel-stocks/{channelStock}', [ChannelStockController::class, 'show'])
                ->name('api.v1.products.channel-stocks.show');
            Route::patch('products/{product}/channel-stocks/{channelStock}', [ChannelStockController::class, 'update'])
                ->middleware('throttle:admin-writes')
                ->name('api.v1.products.channel-stocks.update');
            Route::delete('products/{product}/channel-stocks/{channelStock}', [ChannelStockController::class, 'destroy'])
                ->middleware('throttle:admin-writes')
                ->name('api.v1.products.channel-stocks.destroy');
            Route::post('products/{product}/channel-stocks/{channelStock}/sync', [ChannelStockController::class, 'sync'])
                ->middleware('throttle:admin-writes')
                ->name('api.v1.products.channel-stocks.sync');
        });
    });
});
