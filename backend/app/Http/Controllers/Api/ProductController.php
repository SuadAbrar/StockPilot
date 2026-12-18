<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    /**
     * List paginated products with search, category_id, is_active, and stock totals.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->filled('category_id') ? $request->integer('category_id') : null;
        $isActive = $this->parseBooleanFilter($request->query('is_active'));
        $requestedPerPage = $request->integer('per_page', 15);
        $perPage = $requestedPerPage > 0 ? min($requestedPerPage, 100) : 15;

        $products = Product::query()
            ->with('category')
            ->withStockTotals()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = "%{$search}%";

                $query->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('name', 'like', $pattern)
                        ->orWhere('sku', 'like', $pattern)
                        ->orWhere('generic_name', 'like', $pattern);
                });
            })
            ->when($categoryId !== null && $categoryId > 0, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($isActive !== null, fn (Builder $query) => $query->where('is_active', $isActive))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Store a newly created product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated())
            ->refresh()
            ->load('category')
            ->loadStockTotals();

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display a single product with calculated stock totals.
     */
    public function show(Product $product): ProductResource
    {
        $product->load('category')->loadStockTotals();

        return new ProductResource($product);
    }

    /**
     * Update an existing product (supports full PUT and partial PATCH).
     */
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        $product->refresh()->load('category')->loadStockTotals();

        return new ProductResource($product);
    }

    /**
     * Delete a product only if no batches or stock movements exist.
     */
    public function destroy(Product $product): Response|JsonResponse
    {
        if ($product->batches()->exists() || $product->stockMovements()->exists()) {
            return response()->json([
                'message' => 'Cannot delete product because it has existing batches or stock movements.',
            ], Response::HTTP_CONFLICT);
        }

        $product->delete();

        return response()->noContent();
    }

    private function parseBooleanFilter(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }
}
