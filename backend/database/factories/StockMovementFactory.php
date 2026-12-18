<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'type' => StockMovementType::In,
            'quantity' => 50,
            'quantity_before' => 0,
            'quantity_after' => 50,
            'reference' => 'PO-2026-001',
            'notes' => 'Initial stock receipt',
            'created_at' => now(),
        ];
    }
}
