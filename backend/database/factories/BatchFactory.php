<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    private static int $sequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'supplier_id' => Supplier::factory(),
            'batch_number' => 'ETH-2026-'.str_pad((string) ++self::$sequence, 4, '0', STR_PAD_LEFT),
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity_on_hand' => 50,
            'unit_cost' => 175.50,
            'received_at' => now()->toDateString(),
        ];
    }
}
