<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the six initial GreenCross Pharmacy product categories.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Antibiotics',
                'description' => 'Medications used to treat bacterial infections.',
            ],
            [
                'name' => 'Antiviral',
                'description' => 'Medications used to treat viral infections.',
            ],
            [
                'name' => 'Antifungal',
                'description' => 'Medications used to treat fungal infections.',
            ],
            [
                'name' => 'Antihypertensive',
                'description' => 'Medications used to manage high blood pressure.',
            ],
            [
                'name' => 'Antidepressant',
                'description' => 'Medications used to treat depressive and mood disorders.',
            ],
            [
                'name' => 'Antacid',
                'description' => 'Medications used to neutralize stomach acid and relieve indigestion.',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']],
            );
        }
    }
}
