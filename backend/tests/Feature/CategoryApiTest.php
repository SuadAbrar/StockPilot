<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Administrator');
    }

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

    public function test_it_creates_a_category_with_a_trimmed_name(): void
    {
        $response = $this->postJson('/api/categories', [
            'name' => '  Analgesics  ',
            'description' => 'Pain relief medicines.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Analgesics')
            ->assertJsonPath('data.description', 'Pain relief medicines.')
            ->assertJsonPath('data.products_count', 0);

        $this->assertDatabaseHas('categories', ['name' => 'Analgesics']);
    }

    public function test_it_requires_a_name_when_creating_a_category(): void
    {
        $this->postJson('/api/categories', ['name' => '  '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_it_rejects_duplicate_category_names(): void
    {
        Category::factory()->create(['name' => 'Antibiotics']);

        $this->postJson('/api/categories', ['name' => 'Antibiotics'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_it_validates_category_field_lengths(): void
    {
        $this->postJson('/api/categories', [
            'name' => str_repeat('a', 101),
            'description' => str_repeat('b', 256),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'description']);
    }

    public function test_it_updates_a_category_without_requiring_unchanged_fields(): void
    {
        $category = Category::factory()->create([
            'name' => 'Antibiotics',
            'description' => 'Original description',
        ]);

        $this->patchJson("/api/categories/{$category->id}", [
            'name' => 'Antibiotics',
            'description' => null,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Antibiotics')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.products_count', 0);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'description' => null,
        ]);
    }

    public function test_it_rejects_another_category_name_on_update(): void
    {
        Category::factory()->create(['name' => 'Antibiotics']);
        $category = Category::factory()->create(['name' => 'Antacids']);

        $this->patchJson("/api/categories/{$category->id}", ['name' => 'Antibiotics'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Antacids']);
    }

    public function test_it_renames_a_category_without_changing_its_products(): void
    {
        $category = Category::factory()->create(['name' => 'Pain relief']);
        $category->products()->create([
            'sku' => 'PARA-500',
            'name' => 'Paracetamol 500mg',
            'unit' => 'tablet',
            'selling_price' => 12.50,
        ]);

        $this->patchJson("/api/categories/{$category->id}", ['name' => 'Analgesics'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Analgesics')
            ->assertJsonPath('data.products_count', 1);

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Analgesics']);
        $this->assertDatabaseHas('products', ['category_id' => $category->id, 'sku' => 'PARA-500']);
    }

    public function test_it_requires_a_name_for_a_full_update(): void
    {
        $category = Category::factory()->create();

        $this->putJson("/api/categories/{$category->id}", ['description' => 'Updated'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_category_delete_endpoint_is_disabled(): void
    {
        $category = Category::factory()->create();

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_disabled_category_delete_preserves_categories_with_products(): void
    {
        $category = Category::factory()->create();
        $category->products()->create([
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
            'unit' => 'capsule',
            'selling_price' => 245.00,
        ]);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['category_id' => $category->id, 'sku' => 'AMOX-500']);
    }
}
