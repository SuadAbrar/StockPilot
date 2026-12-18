<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryValuationResource;
use App\Http\Resources\ExpiryReportResource;
use App\Http\Resources\StockLevelResource;
use App\Http\Resources\StockMovementReportResource;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class InventoryReportController extends Controller
{
    /**
     * List movement totals by product and type within an inclusive date range.
     *
     * With no dates, the range is the 30 calendar days ending today. A lone
     * from_date ends today; a lone to_date starts 29 days before that date.
     */
    public function stockMovements(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'from_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        [$fromDate, $toDate] = $this->movementDateRange($filters);

        $movements = DB::table('stock_movements')
            ->join('batches', 'stock_movements.batch_id', '=', 'batches.id')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->select([
                'products.id as product_id',
                'products.name as product_name',
                'products.sku as product_sku',
                'categories.id as category_id',
                'categories.name as category_name',
                'stock_movements.type',
            ])
            // Stock-in/out ledger values are positive; adjustments retain their signed deltas.
            ->selectRaw('SUM(stock_movements.quantity) as quantity_total')
            ->whereDate('stock_movements.created_at', '>=', $fromDate)
            ->whereDate('stock_movements.created_at', '<=', $toDate)
            ->groupBy(
                'products.id',
                'products.name',
                'products.sku',
                'categories.id',
                'categories.name',
                'stock_movements.type',
            )
            ->orderBy('products.name')
            ->orderBy('products.id')
            ->orderBy('stock_movements.type')
            ->paginate($filters['per_page'] ?? 15);

        return StockMovementReportResource::collection($movements)
            ->additional(['date_range' => ['from_date' => $fromDate, 'to_date' => $toDate]]);
    }

    /**
     * List positive-stock batches by expiry status and product filters.
     */
    public function expiry(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['sometimes', 'in:expired,expiring,not_expired'],
            'within_days' => ['sometimes', 'integer', 'min:0', 'max:3650'],
            'product_id' => ['sometimes', 'integer', 'exists:products,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $withinDays = (int) ($filters['within_days'] ?? 30);
        $batches = $this->expiryBatchQuery($filters);

        if (isset($filters['status'])) {
            match ($filters['status']) {
                'expired' => $batches->expired(),
                'expiring' => $batches->expiringWithin($withinDays),
                // This filter includes the entire non-expired set, including expiring batches.
                'not_expired' => $batches->nonExpired(),
            };
        }

        $batches = $batches
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return ExpiryReportResource::collection($batches)
            ->additional(['within_days' => $withinDays]);
    }

    /**
     * List product stock quantities and status, including inactive products by default.
     */
    public function stockLevels(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'status' => ['sometimes', 'in:out_of_stock,low_stock,in_stock'],
            'active' => ['sometimes', 'in:true,false,1,0'],
            'search' => ['sometimes', 'string', 'max:150'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $stockTotals = Product::query()->withStockTotals();
        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : null;
        $products = Product::query()
            ->fromSub($stockTotals->toBase(), 'products')
            ->with('category')
            ->when(isset($filters['category_id']), fn (Builder $query) => $query->where('products.category_id', $filters['category_id']))
            ->when($active !== null, fn (Builder $query) => $query->where('products.is_active', $active))
            ->when(isset($filters['status']), fn (Builder $query) => $this->applyStockStatusFilter($query, $filters['status']))
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $pattern = '%'.trim($filters['search']).'%';
                $query->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('products.name', 'like', $pattern)
                        ->orWhere('products.sku', 'like', $pattern)
                        ->orWhere('products.generic_name', 'like', $pattern);
                });
            })
            ->orderBy('products.name')
            ->orderBy('products.id')
            ->paginate($filters['per_page'] ?? 15);

        return StockLevelResource::collection($products);
    }

    /**
     * List per-product quantities and inventory values from acquisition costs.
     */
    public function inventoryValuation(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'active' => ['sometimes', 'in:true,false,1,0'],
            'search' => ['sometimes', 'string', 'max:150'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $stockTotals = Product::query()->withStockTotals();
        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : null;
        $products = Product::query()
            ->fromSub($stockTotals->toBase(), 'products')
            ->with('category')
            ->select('products.*')
            ->leftJoinSub($this->valuationByProduct(Batch::query()->withStock()), 'physical_values', function (JoinClause $join): void {
                $join->on('physical_values.product_id', '=', 'products.id');
            })
            ->leftJoinSub($this->valuationByProduct(Batch::query()->withStock()->nonExpired()), 'available_values', function (JoinClause $join): void {
                $join->on('available_values.product_id', '=', 'products.id');
            })
            ->leftJoinSub($this->valuationByProduct(Batch::query()->withStock()->expired()), 'expired_values', function (JoinClause $join): void {
                $join->on('expired_values.product_id', '=', 'products.id');
            })
            ->addSelect([
                DB::raw('COALESCE(physical_values.total_value, 0) as physical_valuation'),
                DB::raw('COALESCE(available_values.total_value, 0) as available_valuation'),
                DB::raw('COALESCE(expired_values.total_value, 0) as expired_valuation'),
            ])
            ->when(isset($filters['category_id']), fn (Builder $query) => $query->where('products.category_id', $filters['category_id']))
            ->when($active !== null, fn (Builder $query) => $query->where('products.is_active', $active))
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $pattern = '%'.trim($filters['search']).'%';
                $query->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('products.name', 'like', $pattern)
                        ->orWhere('products.sku', 'like', $pattern)
                        ->orWhere('products.generic_name', 'like', $pattern);
                });
            })
            ->orderBy('products.name')
            ->orderBy('products.id')
            ->paginate($filters['per_page'] ?? 15);

        return InventoryValuationResource::collection($products);
    }

    /**
     * Aggregate positive batch acquisition values by product in SQL.
     */
    private function valuationByProduct(Builder $batches): Builder
    {
        return $batches
            ->select('product_id')
            ->selectRaw('SUM(quantity_on_hand * unit_cost) as total_value')
            ->groupBy('product_id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: string, 1: string}
     */
    private function movementDateRange(array $filters): array
    {
        $today = now()->toDateString();
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;

        if ($fromDate !== null && $toDate !== null) {
            if ($fromDate > $toDate) {
                throw ValidationException::withMessages([
                    'from_date' => ['The from_date must be on or before to_date.'],
                ]);
            }

            return [$fromDate, $toDate];
        }

        if ($fromDate !== null) {
            if ($fromDate > $today) {
                throw ValidationException::withMessages([
                    'from_date' => ['The from_date must be on or before the implied to_date of today.'],
                ]);
            }

            return [$fromDate, $today];
        }

        if ($toDate !== null) {
            return [Carbon::parse($toDate)->subDays(29)->toDateString(), $toDate];
        }

        return [Carbon::parse($today)->subDays(29)->toDateString(), $today];
    }

    /**
     * Start expiry report queries with positive stock and eager-loaded product/supplier details.
     *
     * @param  array<string, mixed>  $filters
     */
    private function expiryBatchQuery(array $filters): Builder
    {
        return Batch::query()
            ->with([
                'product' => fn ($query) => $query->with('category')->withStockTotals(),
                'supplier',
            ])
            ->withStock()
            ->when(isset($filters['product_id']), fn (Builder $query) => $query->where('product_id', $filters['product_id']));
    }

    private function applyStockStatusFilter(Builder $query, string $status): void
    {
        match ($status) {
            'out_of_stock' => $query->whereRaw('COALESCE(products.available_stock, 0) = 0'),
            'low_stock' => $query->whereRaw('COALESCE(products.available_stock, 0) > 0 AND COALESCE(products.available_stock, 0) <= products.reorder_level'),
            'in_stock' => $query->whereRaw('COALESCE(products.available_stock, 0) > products.reorder_level'),
        };
    }
}
