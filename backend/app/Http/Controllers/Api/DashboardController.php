<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DashboardSummaryResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DashboardController extends Controller
{
    /**
     * Return inventory, alert, and valuation totals for the dashboard.
     */
    public function summary(Request $request): DashboardSummaryResource
    {
        $filters = $request->validate([
            'expiring_within_days' => ['sometimes', 'integer', 'min:0', 'max:3650'],
        ]);
        $expiringWithinDays = (int) ($filters['expiring_within_days'] ?? 30);

        $physical = $this->stockAggregate(Batch::query()->withStock());
        $available = $this->stockAggregate(Batch::query()->withStock()->nonExpired());
        $expired = $this->stockAggregate(Batch::query()->withStock()->expired());

        $canViewValuation = $request->user()->hasPermissionTo('reports.valuation.view', 'web');

        return new DashboardSummaryResource([
            'expiring_within_days' => $expiringWithinDays,
            'counts' => [
                'active_products' => Product::query()->active()->count(),
                'active_suppliers' => Supplier::query()->active()->count(),
                'categories' => Category::query()->count(),
                'low_stock_products' => Product::query()->active()->lowStock()->count(),
                'expiring_batches' => Batch::query()->expiringWithin($expiringWithinDays)->count(),
                'expired_batches' => Batch::query()->withStock()->expired()->count(),
            ],
            'stock' => [
                'physical_quantity' => $physical['quantity'],
                'available_quantity' => $available['quantity'],
                'expired_quantity' => $expired['quantity'],
            ],
            'valuation' => $canViewValuation ? [
                'currency' => 'ETB',
                'physical' => $physical['valuation'],
                'available' => $available['valuation'],
                'expired' => $expired['valuation'],
            ] : null,
        ]);
    }

    /**
     * Return the latest stock movements with their batch and product details.
     */
    public function recentMovements(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $movements = StockMovement::query()
            ->with([
                'batch.product' => fn ($query) => $query->with('category')->withStockTotals(),
                'batch.supplier',
                'user',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit((int) ($filters['limit'] ?? 10))
            ->get();

        return StockMovementResource::collection($movements);
    }

    /**
     * Aggregate positive batch quantities and their acquisition cost in SQL.
     *
     * @return array{quantity: int, valuation: string}
     */
    private function stockAggregate(Builder $query): array
    {
        $totals = $query
            ->selectRaw('COALESCE(SUM(quantity_on_hand), 0) as quantity')
            ->selectRaw('COALESCE(SUM(quantity_on_hand * unit_cost), 0) as valuation')
            ->first();

        return [
            'quantity' => (int) $totals->quantity,
            'valuation' => number_format((float) $totals->valuation, 2, '.', ''),
        ];
    }
}
