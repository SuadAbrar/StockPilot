<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_categories_ordered_by_name_with_products_count(): void
    {
        $antiviral = Category::factory()->create(['name' => 'Antiviral']);
        $antibiotics = Category::factory()->create(['name' => 'Antibiotics']);

        $antibiotics->products()->create([
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'unit' => 'capsule',
            'selling_price' => 245.00,
        ]);
        $antibiotics->products()->create([
            'sku' => 'AZIT-250',
            'name' => 'Azithromycin 250mg',
            'generic_name' => 'Azithromycin',
            'unit' => 'tablet',
            'selling_price' => 380.00,
        ]);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $antibiotics->id)
            ->assertJsonPath('data.0.name', 'Antibiotics')
            ->assertJsonPath('data.0.products_count', 2)
            ->assertJsonPath('data.1.id', $antiviral->id)
            ->assertJsonPath('data.1.name', 'Antiviral')
            ->assertJsonPath('data.1.products_count', 0);
    }

    public function test_it_shows_a_single_category_with_products_count(): void
    {
        $category = Category::factory()->create([
            'name' => 'Antacid',
            'description' => 'Medications used to neutralize stomach acid.',
        ]);

        $category->products()->create([
            'sku' => 'OMEP-20',
            'name' => 'Omeprazole 20mg',
            'generic_name' => 'Omeprazole',
            'unit' => 'capsule',
            'selling_price' => 165.50,
        ]);

        $response = $this->getJson("/api/categories/{$category->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.name', 'Antacid')
            ->assertJsonPath('data.description', 'Medications used to neutralize stomach acid.')
            ->assertJsonPath('data.products_count', 1);
    }

    public function test_it_returns_404_when_category_does_not_exist(): void
    {
        $response = $this->getJson('/api/categories/999999');

        $response->assertNotFound();
    }

    public function test_it_returns_seeded_categories(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.name', 'Antacid')
            ->assertJsonPath('data.1.name', 'Antibiotics');
    }
}
