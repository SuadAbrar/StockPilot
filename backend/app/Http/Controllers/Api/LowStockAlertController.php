<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LowStockAlertResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LowStockAlertController extends Controller
{
    /**
     * List active products whose available stock is at or below their reorder level.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'search' => ['sometimes', 'string', 'max:150'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->lowStock()
            ->with('category')
            ->where('is_active', true)
            ->when(isset($filters['category_id']), fn (Builder $query) => $query->where('category_id', $filters['category_id']))
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $pattern = '%'.trim($filters['search']).'%';

                $query->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('name', 'like', $pattern)
                        ->orWhere('sku', 'like', $pattern)
                        ->orWhere('generic_name', 'like', $pattern);
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return LowStockAlertResource::collection($products);
    }
}
