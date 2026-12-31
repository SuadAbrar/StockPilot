<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BatchController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpiryAlertController;
use App\Http\Controllers\Api\InventoryReportController;
use App\Http\Controllers\Api\LowStockAlertController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'status' => 'ok',
        'service' => 'StockPilot API',
        'pharmacy' => 'GreenCross Pharmacy',
    ]);
});

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login');

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::get('/user', [AuthController::class, 'user'])->name('user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/users', [UserController::class, 'index'])
        ->middleware('permission:users.view,web')
        ->name('users.index');
    Route::post('/users', [UserController::class, 'store'])
        ->middleware('permission:users.create,web')
        ->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])
        ->middleware('permission:users.view,web')
        ->name('users.show');
    Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update'])
        ->middleware('permission:users.update|users.update-status|users.assign-roles,web')
        ->name('users.update');

    Route::get('/profile', [ProfileController::class, 'show'])
        ->middleware('permission:profile.view,web')
        ->name('profile.show');
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update'])
        ->middleware('permission:profile.update,web')
        ->name('profile.update');
    Route::match(['put', 'patch'], '/profile/password', [ProfileController::class, 'changePassword'])
        ->middleware('permission:profile.change-password,web')
        ->name('profile.password');

    Route::get('/alerts/low-stock', [LowStockAlertController::class, 'index'])
        ->middleware('permission:alerts.low-stock.view,web')
        ->name('alerts.low-stock.index');
    Route::get('/alerts/expiring', [ExpiryAlertController::class, 'expiring'])
        ->middleware('permission:alerts.expiry.view,web')
        ->name('alerts.expiring.index');
    Route::get('/alerts/expired', [ExpiryAlertController::class, 'expired'])
        ->middleware('permission:expired-stock.view,web')
        ->name('alerts.expired.index');

    Route::get('/dashboard/summary', [DashboardController::class, 'summary'])
        ->middleware('permission:dashboard.view,web')
        ->name('dashboard.summary');
    Route::get('/dashboard/recent-stock-movements', [DashboardController::class, 'recentMovements'])
        ->middleware('permission:dashboard.view,web')
        ->name('dashboard.recent-stock-movements');

    Route::get('/reports/stock-levels', [InventoryReportController::class, 'stockLevels'])
        ->middleware('permission:reports.stock-levels.view,web')
        ->name('reports.stock-levels');
    Route::get('/reports/inventory-valuation', [InventoryReportController::class, 'inventoryValuation'])
        ->middleware('permission:reports.valuation.view,web')
        ->name('reports.inventory-valuation');
    Route::get('/reports/stock-movements', [InventoryReportController::class, 'stockMovements'])
        ->middleware('permission:reports.movements.view,web')
        ->name('reports.stock-movements');
    Route::get('/reports/expiry', [InventoryReportController::class, 'expiry'])
        ->middleware('permission:reports.expiry.view,web')
        ->name('reports.expiry');

    Route::get('/categories', [CategoryController::class, 'index'])
        ->middleware('permission:categories.view,web')
        ->name('categories.index');
    Route::get('/categories/{category}', [CategoryController::class, 'show'])
        ->middleware('permission:categories.view,web')
        ->name('categories.show');
    Route::post('/categories', [CategoryController::class, 'store'])
        ->middleware('permission:categories.create,web')
        ->name('categories.store');
    Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update'])
        ->middleware('permission:categories.update,web')
        ->name('categories.update');

    Route::get('/suppliers', [SupplierController::class, 'index'])
        ->middleware('permission:suppliers.view,web')
        ->name('suppliers.index');
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])
        ->middleware('permission:suppliers.view,web')
        ->name('suppliers.show');
    Route::post('/suppliers', [SupplierController::class, 'store'])
        ->middleware('permission:suppliers.create,web')
        ->name('suppliers.store');
    Route::match(['put', 'patch'], '/suppliers/{supplier}', [SupplierController::class, 'update'])
        ->middleware('permission:suppliers.update|suppliers.update-status,web')
        ->name('suppliers.update');

    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('permission:products.view,web')
        ->name('products.index');
    Route::get('/products/{product}', [ProductController::class, 'show'])
        ->middleware('permission:products.view,web')
        ->name('products.show');
    Route::post('/products', [ProductController::class, 'store'])
        ->middleware('permission:products.create,web')
        ->name('products.store');
    Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])
        ->middleware('permission:products.update|products.update-status,web')
        ->name('products.update');

    Route::get('/batches', [BatchController::class, 'index'])
        ->middleware('permission:batches.view,web')
        ->name('batches.index');
    Route::get('/batches/{batch}', [BatchController::class, 'show'])
        ->middleware('permission:batches.view,web')
        ->name('batches.show');

    Route::post('/stock/in', [StockController::class, 'stockIn'])
        ->middleware('permission:stock.receive,web')
        ->name('stock.in');
    Route::post('/stock/out', [StockController::class, 'stockOut'])
        ->middleware('permission:stock.issue,web')
        ->name('stock.out');
    Route::get('/stock-movements', [StockMovementController::class, 'index'])
        ->middleware('permission:stock-movements.view,web')
        ->name('stock-movements.index');
    Route::post('/stock/adjustments', [StockController::class, 'adjustment'])
        ->middleware('permission:stock-adjustments.create,web')
        ->name('stock.adjustments');
    Route::post('/expired-stock/dispose', [StockController::class, 'disposeExpired'])
        ->middleware('permission:expired-stock.dispose,web')
        ->name('expired-stock.dispose');
});
