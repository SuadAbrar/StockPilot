<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LowStockAlertApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Storekeeper');
    }

    public function test_it_includes_only_active_products_at_or_below_reorder_level_using_available_stock(): void
    {
        $category = Category::factory()->create(['name' => 'Antibiotics']);
        $antacid = Category::factory()->create(['name' => 'Antacid']);
        $antipyretic = Category::factory()->create(['name' => 'Antipyretic']);
        $antihypertensive = Category::factory()->create(['name' => 'Antihypertensive']);
        $antidiabetic = Category::factory()->create(['name' => 'Antidiabetic']);
        $low = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'unit' => 'capsule',
            'sku' => 'AMOX-500',
            'selling_price' => 245.00,
            'reorder_level' => 10,
        ]);
        $zero = Product::factory()->create([
            'category_id' => $antacid->id,
            'name' => 'Omeprazole 20mg',
            'generic_name' => 'Omeprazole',
            'unit' => 'capsule',
            'sku' => 'OMEP-20',
            'selling_price' => 165.50,
            'reorder_level' => 5,
        ]);
        $equal = Product::factory()->create([
            'category_id' => $antipyretic->id,
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Paracetamol',
            'unit' => 'tablet',
            'sku' => 'PARA-500',
            'selling_price' => 85.00,
            'reorder_level' => 1,
        ]);
        $healthy = Product::factory()->create([
            'category_id' => $antidiabetic->id,
            'name' => 'Metformin 500mg',
            'generic_name' => 'Metformin',
            'unit' => 'tablet',
            'sku' => 'METF-500',
            'selling_price' => 120.00,
            'reorder_level' => 10,
        ]);
        $inactive = Product::factory()->inactive()->create([
            'category_id' => $antihypertensive->id,
            'name' => 'Amlodipine 5mg',
            'generic_name' => 'Amlodipine',
            'unit' => 'tablet',
            'sku' => 'AMLO-5',
            'selling_price' => 145.00,
            'reorder_level' => 10,
        ]);

        Batch::factory()->create([
            'product_id' => $low->id,
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 4,
            'unit_cost' => 175.50,
        ]);
        Batch::factory()->create([
            'product_id' => $low->id,
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 20,
        ]);
        Batch::factory()->create([
            'product_id' => $low->id,
            'expiry_date' => now()->addDay()->toDateString(),
            'quantity_on_hand' => 0,
        ]);
        Batch::factory()->create([
            'product_id' => $equal->id,
            'expiry_date' => now()->addDays(10)->toDateString(),
            'quantity_on_hand' => 1,
        ]);
        Batch::factory()->create([
            'product_id' => $healthy->id,
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 11,
        ]);
        Batch::factory()->create([
            'product_id' => $inactive->id,
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 1,
        ]);

        $response = $this->getJson('/api/alerts/low-stock?per_page=10');
        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);

        $alerts = collect($response->json('data'))->keyBy('id');
        $this->assertSame(1, $alerts[$equal->id]['available_stock']);
        $this->assertSame(0, $alerts[$equal->id]['shortage_quantity']);
        $this->assertSame(4, $alerts[$low->id]['available_stock']);
        $this->assertSame(6, $alerts[$low->id]['shortage_quantity']);
        $this->assertSame('Antibiotics', $alerts[$low->id]['category']['name']);
        $this->assertSame(0, $alerts[$zero->id]['available_stock']);
        $this->assertSame(5, $alerts[$zero->id]['shortage_quantity']);
    }

    public function test_it_filters_by_category_search_and_paginates(): void
    {
        $antibiotics = Category::factory()->create(['name' => 'Antibiotics']);
        $antacids = Category::factory()->create(['name' => 'Antacid']);
        $matching = Product::factory()->create([
            'category_id' => $antibiotics->id,
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMOX-500',
            'generic_name' => 'Amoxicillin',
            'unit' => 'capsule',
            'selling_price' => 245.00,
            'reorder_level' => 10,
        ]);
        Product::factory()->create([
            'category_id' => $antibiotics->id,
            'name' => 'Azithromycin 250mg',
            'generic_name' => 'Azithromycin',
            'unit' => 'tablet',
            'sku' => 'AZIT-250',
            'selling_price' => 380.00,
            'reorder_level' => 10,
        ]);
        Product::factory()->create([
            'category_id' => $antacids->id,
            'name' => 'Omeprazole 20mg',
            'generic_name' => 'Omeprazole',
            'unit' => 'capsule',
            'sku' => 'OMEP-20',
            'selling_price' => 165.50,
            'reorder_level' => 10,
        ]);

        $this->getJson('/api/alerts/low-stock?category_id='.$antibiotics->id.'&search=Amoxicillin&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_it_returns_an_empty_page_when_no_active_products_are_low(): void
    {
        $product = Product::factory()->create(['reorder_level' => 2]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addDay()->toDateString(),
            'quantity_on_hand' => 3,
        ]);

        $this->getJson('/api/alerts/low-stock')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_it_rejects_invalid_filters(): void
    {
        $this->getJson('/api/alerts/low-stock?category_id=999999&per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'per_page']);
    }
}
