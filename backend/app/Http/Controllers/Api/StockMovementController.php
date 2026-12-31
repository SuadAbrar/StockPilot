<?php

namespace App\Http\Controllers\Api;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Resources\StockMovementResource;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockMovementController extends Controller
{
    /**
     * List the append-only stock movement audit history.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'product_id' => ['sometimes', 'integer', 'min:1'],
            'batch_id' => ['sometimes', 'integer', 'min:1'],
            'type' => ['sometimes', 'string', 'in:in,out,adjustment'],
            'from_date' => ['sometimes', 'date'],
            'to_date' => ['sometimes', 'date', 'after_or_equal:from_date'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $movements = StockMovement::query()
            ->with(['batch.product.category', 'batch.supplier', 'user'])
            ->when(isset($filters['product_id']), function (Builder $query) use ($filters): void {
                $query->whereHas('batch', fn (Builder $batchQuery) => $batchQuery->where('product_id', $filters['product_id']));
            })
            ->when(isset($filters['batch_id']), fn (Builder $query) => $query->where('batch_id', $filters['batch_id']))
            ->when(isset($filters['type']), fn (Builder $query) => $query->where('type', StockMovementType::from($filters['type'])->value))
            ->when(isset($filters['from_date']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['from_date']))
            ->when(isset($filters['to_date']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['to_date']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return StockMovementResource::collection($movements);
    }
}
