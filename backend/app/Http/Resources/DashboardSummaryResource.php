<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardSummaryResource extends JsonResource
{
    /**
     * Transform dashboard totals into an API response.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'expiring_within_days' => (int) $this['expiring_within_days'],
            'counts' => $this['counts'],
            'stock' => $this['stock'],
            'valuation' => $this['valuation'],
        ];
    }
}
