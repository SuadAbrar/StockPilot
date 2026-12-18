<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class InventoryValuationResource extends JsonResource
{
    /**
     * Transform product stock and acquisition value totals into a report row.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $physicalStock = (int) ($this->physical_stock ?? 0);
        $availableStock = (int) ($this->available_stock ?? 0);
        $expiredStock = (int) ($this->expired_stock ?? 0);
        $physicalValue = (float) ($this->physical_valuation ?? 0);
        $availableValue = (float) ($this->available_valuation ?? 0);
        $expiredValue = (float) ($this->expired_valuation ?? 0);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'is_active' => (bool) $this->is_active,
            'physical_stock' => $physicalStock,
            'physical_unit_cost' => $this->weightedUnitCost($physicalValue, $physicalStock),
            'physical_valuation' => $this->formatValue($physicalValue),
            'available_stock' => $availableStock,
            'available_unit_cost' => $this->weightedUnitCost($availableValue, $availableStock),
            'available_valuation' => $this->formatValue($availableValue),
            'expired_stock' => $expiredStock,
            'expired_unit_cost' => $this->weightedUnitCost($expiredValue, $expiredStock),
            'expired_valuation' => $this->formatValue($expiredValue),
            'currency' => 'ETB',
        ];
    }

    private function weightedUnitCost(float $value, int $quantity): ?string
    {
        return $quantity > 0 ? $this->formatValue($value / $quantity) : null;
    }

    private function formatValue(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
