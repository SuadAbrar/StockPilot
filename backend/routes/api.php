<?php

use App\Http\Controllers\Api\BatchController;
use App\Http\Controllers\Api\CategoryController;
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

Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::apiResource('suppliers', SupplierController::class);
Route::apiResource('products', ProductController::class);
Route::apiResource('batches', BatchController::class)->only(['index', 'show']);

Route::post('/stock/in', [StockController::class, 'stockIn'])->name('stock.in');
Route::post('/stock/out', [StockController::class, 'stockOut'])->name('stock.out');
Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
Route::post('/stock/adjustments', [StockController::class, 'adjustment'])->name('stock.adjustments');