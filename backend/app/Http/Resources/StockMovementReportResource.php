<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementReportResource extends JsonResource
{
    /**
     * Transform grouped stock movement totals into a report row.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product' => [
                'id' => (int) $this->product_id,
                'name' => $this->product_name,
                'sku' => $this->product_sku,
                'category' => $this->category_id === null ? null : [
                    'id' => (int) $this->category_id,
                    'name' => $this->category_name,
                ],
            ],
            'type' => $this->type,
            'quantity_total' => (int) $this->quantity_total,
        ];
    }
}
