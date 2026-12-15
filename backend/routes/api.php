<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'status' => 'ok',
        'service' => 'StockPilot API',
        'pharmacy' => 'GreenCross Pharmacy',
    ]);
});
