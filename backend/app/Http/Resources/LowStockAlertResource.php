<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class LowStockAlertResource extends JsonResource
{
    /**
     * Transform the product alert into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $availableStock = (int) ($this->available_stock ?? 0);
        $reorderLevel = (int) $this->reorder_level;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'generic_name' => $this->generic_name,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'available_stock' => $availableStock,
            'reorder_level' => $reorderLevel,
            'shortage_quantity' => max(0, $reorderLevel - $availableStock),
        ];
    }
}
