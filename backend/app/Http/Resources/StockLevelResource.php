<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class StockLevelResource extends JsonResource
{
    /**
     * Transform product stock totals into a report row.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $availableStock = (int) ($this->available_stock ?? 0);
        $reorderLevel = (int) $this->reorder_level;
        $status = match (true) {
            $availableStock === 0 => 'out_of_stock',
            $availableStock <= $reorderLevel => 'low_stock',
            default => 'in_stock',
        };

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'generic_name' => $this->generic_name,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'physical_stock' => (int) ($this->physical_stock ?? 0),
            'available_stock' => $availableStock,
            'expired_stock' => (int) ($this->expired_stock ?? 0),
            'reorder_level' => $reorderLevel,
            'stock_status' => $status,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
