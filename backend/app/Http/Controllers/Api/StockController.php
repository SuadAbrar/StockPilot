<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DisposeExpiredStockRequest;
use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Http\Requests\StoreStockInRequest;
use App\Http\Requests\StoreStockOutRequest;
use App\Http\Resources\BatchResource;
use App\Http\Resources\StockMovementResource;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class StockController extends Controller
{
    /**
     * Receive stock into a new or existing matching batch.
     */
    public function stockIn(StoreStockInRequest $request, InventoryService $inventoryService): JsonResponse
    {
        $result = $inventoryService->stockIn($request->validated(), $request->user()->id);

        return response()->json([
            'data' => [
                'batch' => new BatchResource($result['batch']),
                'movement' => new StockMovementResource($result['movement']),
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Dispense stock from available batches using FEFO order.
     */
    public function stockOut(StoreStockOutRequest $request, InventoryService $inventoryService): JsonResponse
    {
        $movements = $inventoryService->stockOut($request->validated(), $request->user()->id);

        return response()->json([
            'data' => StockMovementResource::collection($movements),
        ], Response::HTTP_CREATED);
    }

    /**
     * Correct the on-hand quantity for a specific batch.
     */
    public function adjustment(StoreStockAdjustmentRequest $request, InventoryService $inventoryService): JsonResponse
    {
        $result = $inventoryService->adjust($request->validated(), $request->user()->id);

        return response()->json([
            'data' => [
                'batch' => new BatchResource($result['batch']),
                'movement' => new StockMovementResource($result['movement']),
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Dispose of remaining stock from an expired batch.
     */
    public function disposeExpired(DisposeExpiredStockRequest $request, InventoryService $inventoryService): JsonResponse
    {
        $result = $inventoryService->disposeExpired($request->validated(), $request->user()->id);

        return response()->json([
            'data' => [
                'batch' => new BatchResource($result['batch']),
                'movement' => new StockMovementResource($result['movement']),
            ],
        ], Response::HTTP_CREATED);
    }
}
