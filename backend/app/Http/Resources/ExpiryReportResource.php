<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Batch */
class ExpiryReportResource extends JsonResource
{
    /**
     * Transform a positive-stock batch into an expiry report row.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = now()->startOfDay();
        $expiryDay = $this->expiry_date->copy()->startOfDay();
        $withinDays = (int) $request->query('within_days', 30);
        $cutoff = $today->copy()->addDays($withinDays);
        $expiryStatus = match (true) {
            $expiryDay->lt($today) => 'expired',
            $expiryDay->lte($cutoff) => 'expiring',
            default => 'not_expired',
        };

        return [
            'id' => $this->id,
            'batch_number' => $this->batch_number,
            'product' => [
                'id' => $this->product->id,
                'name' => $this->product->name,
                'sku' => $this->product->sku,
                'generic_name' => $this->product->generic_name,
            ],
            'supplier' => $this->supplier === null ? null : [
                'id' => $this->supplier->id,
                'name' => $this->supplier->name,
            ],
            'expiry_date' => $this->expiry_date->toDateString(),
            'remaining_quantity' => (int) $this->quantity_on_hand,
            'days_until_expiry' => (int) $today->diffInDays($expiryDay, false),
            'expiry_status' => $expiryStatus,
        ];
    }
}
