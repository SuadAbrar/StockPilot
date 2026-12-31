<?php

namespace App\Http\Resources;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockMovement */
class StockMovementResource extends JsonResource
{
    /**
     * Transform the stock movement resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'batch_id' => $this->batch_id,
            'batch' => new BatchResource($this->whenLoaded('batch')),
            'type' => $this->type->value,
            'reason' => $this->reason?->value,
            'user' => $this->whenLoaded(
                'user',
                fn (): ?array => $this->user === null
                    ? null
                    : ['id' => $this->user->id, 'name' => $this->user->name],
            ),
            'quantity' => (int) $this->quantity,
            'quantity_before' => (int) $this->quantity_before,
            'quantity_after' => (int) $this->quantity_after,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
