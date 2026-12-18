<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    private static int $sequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = [
            ['name' => 'Antibiotics', 'description' => 'Medications used to treat bacterial infections.'],
            ['name' => 'Antiviral', 'description' => 'Medications used to treat viral infections.'],
            ['name' => 'Antifungal', 'description' => 'Medications used to treat fungal infections.'],
            ['name' => 'Antihypertensive', 'description' => 'Medications used to manage high blood pressure.'],
            ['name' => 'Antidepressant', 'description' => 'Medications used to treat depressive and mood disorders.'],
            ['name' => 'Antacid', 'description' => 'Medications used to neutralize stomach acid.'],
        ];
        $category = $categories[self::$sequence % count($categories)];
        self::$sequence++;

        if (self::$sequence > count($categories)) {
            $category['name'] .= ' '.self::$sequence;
        }

        return [
            'name' => $category['name'],
            'description' => $category['description'],
        ];
    }
}
