<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class ProductResource extends JsonResource
{
    /**
     * Transform the product resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'sku' => $this->sku,
            'name' => $this->name,
            'generic_name' => $this->generic_name,
            'unit' => $this->unit,
            'selling_price' => (string) $this->selling_price,
            'currency' => 'ETB',
            'reorder_level' => (int) $this->reorder_level,
            'is_active' => (bool) $this->is_active,
            'physical_stock' => (int) ($this->physical_stock ?? 0),
            'available_stock' => (int) ($this->available_stock ?? 0),
            'expired_stock' => (int) ($this->expired_stock ?? 0),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
