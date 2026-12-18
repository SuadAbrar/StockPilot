<?php

use App\Http\Controllers\Api\BatchController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpiryAlertController;
use App\Http\Controllers\Api\InventoryReportController;
use App\Http\Controllers\Api\LowStockAlertController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'status' => 'ok',
        'service' => 'StockPilot API',
        'pharmacy' => 'GreenCross Pharmacy',
    ]);
});

Route::get('/alerts/low-stock', [LowStockAlertController::class, 'index'])->name('alerts.low-stock.index');
Route::get('/alerts/expiring', [ExpiryAlertController::class, 'expiring'])->name('alerts.expiring.index');
Route::get('/alerts/expired', [ExpiryAlertController::class, 'expired'])->name('alerts.expired.index');
Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');
Route::get('/dashboard/recent-stock-movements', [DashboardController::class, 'recentMovements'])->name('dashboard.recent-stock-movements');
Route::get('/reports/stock-levels', [InventoryReportController::class, 'stockLevels'])->name('reports.stock-levels');
Route::get('/reports/inventory-valuation', [InventoryReportController::class, 'inventoryValuation'])->name('reports.inventory-valuation');
Route::get('/reports/stock-movements', [InventoryReportController::class, 'stockMovements'])->name('reports.stock-movements');
Route::get('/reports/expiry', [InventoryReportController::class, 'expiry'])->name('reports.expiry');

Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::apiResource('suppliers', SupplierController::class);
Route::apiResource('products', ProductController::class);
Route::apiResource('batches', BatchController::class)->only(['index', 'show']);

Route::post('/stock/in', [StockController::class, 'stockIn'])->name('stock.in');
Route::post('/stock/out', [StockController::class, 'stockOut'])->name('stock.out');
Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
Route::post('/stock/adjustments', [StockController::class, 'adjustment'])->name('stock.adjustments');
