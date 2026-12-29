<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Pharmacist');
    }

    public function test_it_lists_paginated_products_with_calculated_stock_totals(): void
    {
        $category = Category::factory()->create(['name' => 'Antibiotics']);
        $supplier = Supplier::factory()->create(['name' => 'Abyssinia Pharma Wholesale']);

        $amoxicillin = Product::factory()->create([
            'category_id' => $category->id,
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
            'selling_price' => 245.00,
        ]);

        // Expiring in future -> available + physical
        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2604-01',
            'expiry_date' => now()->addMonths(3)->toDateString(),
            'quantity_on_hand' => 40,
            'unit_cost' => 170.00,
        ]);

        // Expiring today -> counts as available + physical (expiry_date >= today)
        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2603-01',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 15,
            'unit_cost' => 170.00,
        ]);

        // Expired yesterday -> counts as expired + physical
        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2501-01',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 10,
            'unit_cost' => 170.00,
        ]);

        // Depleted batch -> ignored in positive totals
        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2606-01',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'quantity_on_hand' => 0,
            'unit_cost' => 170.00,
        ]);

        // Product with no batches -> all stock totals default to 0
        $azithromycin = Product::factory()->create([
            'category_id' => $category->id,
            'sku' => 'AZIT-250',
            'name' => 'Azithromycin 250mg',
            'selling_price' => 380.00,
        ]);

        Product::factory()->count(3)->sequence(
            [
                'sku' => 'CEPH-500',
                'name' => 'Cephalexin 500mg',
                'generic_name' => 'Cephalexin',
                'unit' => 'capsule',
                'selling_price' => 230.00,
            ],
            [
                'sku' => 'CIPR-500',
                'name' => 'Ciprofloxacin 500mg',
                'generic_name' => 'Ciprofloxacin',
                'unit' => 'tablet',
                'selling_price' => 210.00,
            ],
            [
                'sku' => 'DOXY-100',
                'name' => 'Doxycycline 100mg',
                'generic_name' => 'Doxycycline',
                'unit' => 'capsule',
                'selling_price' => 195.00,
            ],
        )->create(['category_id' => $category->id]);

        $response = $this->getJson('/api/products?per_page=3&page=1');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('data.0.id', $amoxicillin->id)
            ->assertJsonPath('data.0.selling_price', '245.00')
            ->assertJsonPath('data.0.currency', 'ETB')
            ->assertJsonPath('data.0.physical_stock', 65)
            ->assertJsonPath('data.0.available_stock', 55)
            ->assertJsonPath('data.0.expired_stock', 10)
            ->assertJsonPath('data.0.category.name', 'Antibiotics')
            ->assertJsonPath('data.1.id', $azithromycin->id)
            ->assertJsonPath('data.1.physical_stock', 0)
            ->assertJsonPath('data.1.available_stock', 0)
            ->assertJsonPath('data.1.expired_stock', 0);
    }

    public function test_it_searches_and_filters_products_by_sku_name_generic_name_category_and_active(): void
    {
        $antibiotics = Category::factory()->create(['name' => 'Antibiotics']);
        $antacid = Category::factory()->create(['name' => 'Antacid']);

        $amox = Product::factory()->create([
            'category_id' => $antibiotics->id,
            'sku' => 'AMOX-500',
            'name' => 'Amoxil 500mg',
            'generic_name' => 'Amoxicillin Trihydrate',
            'is_active' => true,
        ]);

        Product::factory()->inactive()->create([
            'category_id' => $antibiotics->id,
            'sku' => 'AMOX-250',
            'name' => 'Amoxil 250mg',
            'generic_name' => 'Amoxicillin Trihydrate',
        ]);

        $omeprazole = Product::factory()->create([
            'category_id' => $antacid->id,
            'sku' => 'OMEP-20',
            'name' => 'Losec 20mg',
            'generic_name' => 'Omeprazole',
            'is_active' => true,
        ]);

        // Search by generic_name + is_active
        $this->getJson('/api/products?search=Trihydrate&is_active=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $amox->id);

        // Search by SKU
        $this->getJson('/api/products?search=OMEP-20')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $omeprazole->id);

        // Filter by category_id + is_active=false
        $this->getJson("/api/products?category_id={$antibiotics->id}&is_active=false")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'AMOX-250');
    }

    public function test_it_creates_a_product_and_validates_payload(): void
    {
        $category = Category::factory()->create(['name' => 'Antihypertensive']);

        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'sku' => 'AMLO-5',
            'name' => 'Amlodipine 5mg',
            'generic_name' => 'Amlodipine Besylate',
            'unit' => 'tablet',
            'selling_price' => 195.50,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'AMLO-5')
            ->assertJsonPath('data.selling_price', '195.50')
            ->assertJsonPath('data.currency', 'ETB')
            ->assertJsonPath('data.reorder_level', 10)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.physical_stock', 0)
            ->assertJsonPath('data.available_stock', 0)
            ->assertJsonPath('data.expired_stock', 0);

        $this->assertDatabaseHas('products', [
            'sku' => 'AMLO-5',
            'selling_price' => 195.50,
            'reorder_level' => 10,
            'is_active' => 1,
        ]);

        // Duplicate SKU, missing category, invalid price fail validation
        $this->postJson('/api/products', [
            'category_id' => 999999,
            'sku' => 'AMLO-5',
            'name' => '',
            'unit' => '',
            'selling_price' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'sku', 'name', 'unit', 'selling_price']);
    }

    public function test_it_shows_a_product_with_stock_totals_and_returns_404_when_missing(): void
    {
        $product = Product::factory()->create(['selling_price' => 310.00]);

        Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addMonths(4)->toDateString(),
            'quantity_on_hand' => 25,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->subDays(5)->toDateString(),
            'quantity_on_hand' => 5,
        ]);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.selling_price', '310.00')
            ->assertJsonPath('data.currency', 'ETB')
            ->assertJsonPath('data.physical_stock', 30)
            ->assertJsonPath('data.available_stock', 25)
            ->assertJsonPath('data.expired_stock', 5);

        $this->getJson('/api/products/999999')
            ->assertNotFound();
    }

    public function test_it_updates_product_with_put_and_supports_partial_patch(): void
    {
        $category = Category::factory()->create(['name' => 'Antifungal']);
        $otherFluconazole = Product::factory()->create([
            'category_id' => $category->id,
            'sku' => 'FLUC-150-ALT',
            'name' => 'Fluconazole 150mg',
            'generic_name' => 'Fluconazole',
            'unit' => 'capsule',
            'selling_price' => 280.00,
        ]);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'sku' => 'FLUC-150',
            'name' => 'Fluconazole 150mg',
            'generic_name' => 'Fluconazole',
            'unit' => 'capsule',
            'selling_price' => 280.00,
            'reorder_level' => 15,
            'is_active' => true,
        ]);

        // PUT requires core fields
        $this->putJson("/api/products/{$product->id}", [
            'selling_price' => 295.00,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'sku', 'name', 'unit']);

        // Full PUT succeeds while keeping its own SKU
        $this->putJson("/api/products/{$product->id}", [
            'category_id' => $category->id,
            'sku' => 'FLUC-150',
            'name' => 'Fluconazole 150mg Pack',
            'generic_name' => 'Fluconazole',
            'unit' => 'pack',
            'selling_price' => 295.00,
            'reorder_level' => 20,
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Fluconazole 150mg Pack')
            ->assertJsonPath('data.selling_price', '295.00');

        // Genuine partial PATCH only updates provided fields
        $this->patchJson("/api/products/{$product->id}", [
            'selling_price' => 320.00,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.sku', 'FLUC-150')
            ->assertJsonPath('data.name', 'Fluconazole 150mg Pack')
            ->assertJsonPath('data.unit', 'pack')
            ->assertJsonPath('data.reorder_level', 20)
            ->assertJsonPath('data.selling_price', '320.00')
            ->assertJsonPath('data.is_active', false);

        // PATCH cannot steal another product's SKU
        $this->patchJson("/api/products/{$product->id}", [
            'sku' => $otherFluconazole->sku,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_product_delete_endpoint_is_disabled(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson("/api/products/{$product->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_disabled_product_delete_preserves_products_with_batches_or_stock_movements(): void
    {
        $product = Product::factory()->create();
        $batch = Batch::factory()->create(['product_id' => $product->id]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'type' => StockMovementType::In,
        ]);

        $this->deleteJson("/api/products/{$product->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
