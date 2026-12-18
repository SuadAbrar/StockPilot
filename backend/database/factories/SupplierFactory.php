<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Abyssinia Pharma Distributors',
            'contact_person' => 'Selamawit Bekele',
            'phone' => '+251911234567',
            'email' => 'orders@abyssiniapharma.et',
            'address' => 'Bole Sub-City, Addis Ababa',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
