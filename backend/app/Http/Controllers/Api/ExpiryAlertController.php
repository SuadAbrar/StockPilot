<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BatchResource;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExpiryAlertController extends Controller
{
    /**
     * List positive-stock batches expiring from today through the requested cutoff.
     */
    public function expiring(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'within_days' => ['sometimes', 'integer', 'min:0', 'max:3650'],
            'product_id' => ['sometimes', 'integer', 'exists:products,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $withinDays = (int) ($filters['within_days'] ?? 30);

        $batches = $this->baseQuery($filters)
            ->expiringWithin($withinDays)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return BatchResource::collection($batches);
    }

    /**
     * List expired batches that still have positive stock.
     */
    public function expired(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'product_id' => ['sometimes', 'integer', 'exists:products,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $batches = $this->baseQuery($filters)
            ->expired()
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return BatchResource::collection($batches);
    }

    /**
     * Start alert queries with shared positive-stock filtering and eager-loaded details.
     *
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        return Batch::query()
            ->with([
                'product' => fn ($query) => $query->with('category')->withStockTotals(),
                'supplier',
            ])
            ->withStock()
            ->when(isset($filters['product_id']), fn (Builder $query) => $query->where('product_id', $filters['product_id']));
    }
}
