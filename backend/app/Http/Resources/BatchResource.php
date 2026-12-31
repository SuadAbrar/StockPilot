<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Batch */
class BatchResource extends JsonResource
{
    /**
     * Transform the batch resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = now()->startOfDay();
        $expiryDay = $this->expiry_date->copy()->startOfDay();
        $canViewUnitCost = $request->user()?->hasPermissionTo('reports.valuation.view', 'web') ?? false;

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product' => new ProductResource($this->whenLoaded('product')),
            'supplier_id' => $this->supplier_id,
            'supplier' => new SupplierResource($this->whenLoaded('supplier')),
            'batch_number' => $this->batch_number,
            'expiry_date' => $this->expiry_date?->toDateString(),
            'is_expired' => $expiryDay->lt($today),
            'days_until_expiry' => (int) $today->diffInDays($expiryDay, false),
            'quantity_on_hand' => (int) $this->quantity_on_hand,
            'unit_cost' => $this->when($canViewUnitCost, (string) $this->unit_cost),
            'currency' => 'ETB',
            'received_at' => $this->received_at?->toDateString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
