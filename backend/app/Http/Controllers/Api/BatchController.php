<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BatchResource;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BatchController extends Controller
{
    /**
     * List paginated batches ordered by FEFO with product, supplier, status, and expiry filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->query('search', ''));
        $productId = $request->filled('product_id') ? $request->integer('product_id') : null;
        $supplierId = $request->filled('supplier_id') ? $request->integer('supplier_id') : null;
        $status = trim((string) $request->query('status', ''));
        $expiringWithinDays = $this->parseNonNegativeInt($request->query('expiring_within_days'));
        $requestedPerPage = $request->integer('per_page', 15);
        $perPage = $requestedPerPage > 0 ? min($requestedPerPage, 100) : 15;

        $batches = Batch::query()
            ->with($this->batchRelations())
            ->when($productId !== null && $productId > 0, fn (Builder $query) => $query->where('product_id', $productId))
            ->when($supplierId !== null && $supplierId > 0, fn (Builder $query) => $query->where('supplier_id', $supplierId))
            ->when($status !== '', fn (Builder $query) => $this->applyStatusFilter($query, $status))
            ->when($expiringWithinDays !== null, function (Builder $query) use ($expiringWithinDays): void {
                $cutoffDate = now()->addDays($expiringWithinDays)->toDateString();

                $query->withStock()
                    ->nonExpired()
                    ->whereDate('expiry_date', '<=', $cutoffDate);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = "%{$search}%";

                $query->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('batch_number', 'like', $pattern)
                        ->orWhereHas('product', function (Builder $productQuery) use ($pattern): void {
                            $productQuery->where('name', 'like', $pattern)
                                ->orWhere('sku', 'like', $pattern);
                        });
                });
            })
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->paginate($perPage);

        return BatchResource::collection($batches);
    }

    /**
     * Display a single batch with its product and supplier details.
     */
    public function show(Batch $batch): BatchResource
    {
        $batch->load($this->batchRelations());

        return new BatchResource($batch);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function batchRelations(): array
    {
        return [
            'product' => fn ($query) => $query->with('category')->withStockTotals(),
            'supplier',
        ];
    }

    private function applyStatusFilter(Builder $query, string $status): void
    {
        match ($status) {
            'available' => $query->withStock()->nonExpired(),
            'expired' => $query->withStock()->expired(),
            'depleted' => $query->where('quantity_on_hand', 0),
            default => null,
        };
    }

    private function parseNonNegativeInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $intValue = (int) $value;

        return $intValue >= 0 ? $intValue : null;
    }
}
