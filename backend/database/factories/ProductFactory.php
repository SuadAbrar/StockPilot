<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    private static int $skuSequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => fn () => Category::query()->firstOrCreate(
                ['name' => 'Antibiotics'],
                ['description' => 'Medications used to treat bacterial infections.'],
            )->id,
            'sku' => 'AMOX-500-'.str_pad((string) ++self::$skuSequence, 4, '0', STR_PAD_LEFT),
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'unit' => 'capsule',
            'selling_price' => 245.00,
            'reorder_level' => 10,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
