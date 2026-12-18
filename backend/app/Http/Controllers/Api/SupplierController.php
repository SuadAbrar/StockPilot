<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SupplierController extends Controller
{
    /**
     * List paginated suppliers with optional search, is_active, and per_page filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->query('search', ''));
        $isActive = $this->parseBooleanFilter($request->query('is_active'));
        $requestedPerPage = $request->integer('per_page', 15);
        $perPage = $requestedPerPage > 0 ? min($requestedPerPage, 100) : 15;

        $suppliers = Supplier::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = "%{$search}%";

                $query->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('name', 'like', $pattern)
                        ->orWhere('contact_person', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhere('phone', 'like', $pattern);
                });
            })
            ->when($isActive !== null, fn (Builder $query) => $query->where('is_active', $isActive))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage);

        return SupplierResource::collection($suppliers);
    }

    /**
     * Store a newly created supplier.
     */
    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $supplier = Supplier::create($request->validated())->refresh();

        return (new SupplierResource($supplier))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display a single supplier.
     */
    public function show(Supplier $supplier): SupplierResource
    {
        return new SupplierResource($supplier);
    }

    /**
     * Update an existing supplier (supports full PUT and partial PATCH).
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier): SupplierResource
    {
        $supplier->update($request->validated());

        return new SupplierResource($supplier->refresh());
    }

    /**
     * Delete a supplier only if no batches reference it.
     */
    public function destroy(Supplier $supplier): Response|JsonResponse
    {
        if ($supplier->batches()->exists()) {
            return response()->json([
                'message' => 'Cannot delete supplier because it is referenced by existing batches.',
            ], Response::HTTP_CONFLICT);
        }

        $supplier->delete();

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
