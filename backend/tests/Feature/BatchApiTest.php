<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Storekeeper');
    }

    public function test_it_lists_paginated_batches_in_fefo_order_with_expiry_metadata(): void
    {
        $category = Category::factory()->create(['name' => 'Antibiotics']);
        $supplier = Supplier::factory()->create(['name' => 'Abyssinia Pharma Distributors']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
            'selling_price' => 245.00,
        ]);

        $laterBatch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2026-003',
            'expiry_date' => now()->addDays(90)->toDateString(),
            'quantity_on_hand' => 40,
            'unit_cost' => 175.00,
        ]);

        $expiredBatch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2026-001',
            'expiry_date' => now()->subDays(2)->toDateString(),
            'quantity_on_hand' => 10,
            'unit_cost' => 160.00,
        ]);

        $todayBatch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2026-002',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 15,
            'unit_cost' => 170.00,
        ]);

        $response = $this->getJson('/api/batches?per_page=2&page=1');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $expiredBatch->id)
            ->assertJsonPath('data.0.is_expired', true)
            ->assertJsonPath('data.0.days_until_expiry', -2)
            ->assertJsonMissingPath('data.0.unit_cost')
            ->assertJsonPath('data.0.currency', 'ETB')
            ->assertJsonPath('data.0.product.physical_stock', 65)
            ->assertJsonPath('data.0.product.available_stock', 55)
            ->assertJsonPath('data.0.product.expired_stock', 10)
            ->assertJsonPath('data.0.supplier.name', 'Abyssinia Pharma Distributors')
            ->assertJsonPath('data.1.id', $todayBatch->id)
            ->assertJsonPath('data.1.is_expired', false)
            ->assertJsonPath('data.1.days_until_expiry', 0);

        $this->getJson('/api/batches?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $laterBatch->id)
            ->assertJsonPath('data.0.is_expired', false)
            ->assertJsonPath('data.0.days_until_expiry', 90);
    }

    public function test_it_filters_batches_by_product_supplier_status_expiring_days_and_search(): void
    {
        $supplierA = Supplier::factory()->create(['name' => 'Addis Med Wholesale']);
        $supplierB = Supplier::factory()->create(['name' => 'Sheba Medical Supplies']);

        $amox = Product::factory()->create([
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
        ]);
        $omep = Product::factory()->create([
            'sku' => 'OMEP-20',
            'name' => 'Omeprazole 20mg',
        ]);

        $availableSoon = Batch::factory()->create([
            'product_id' => $amox->id,
            'supplier_id' => $supplierA->id,
            'batch_number' => 'ETH-AMOX-2601-01',
            'expiry_date' => now()->addDays(15)->toDateString(),
            'quantity_on_hand' => 25,
        ]);

        $availableFar = Batch::factory()->create([
            'product_id' => $omep->id,
            'supplier_id' => $supplierB->id,
            'batch_number' => 'ETH-OMEP-2602-01',
            'expiry_date' => now()->addDays(120)->toDateString(),
            'quantity_on_hand' => 30,
        ]);

        $expired = Batch::factory()->create([
            'product_id' => $amox->id,
            'supplier_id' => $supplierA->id,
            'batch_number' => 'ETH-AMOX-2501-03',
            'expiry_date' => now()->subDays(5)->toDateString(),
            'quantity_on_hand' => 8,
        ]);

        $depleted = Batch::factory()->create([
            'product_id' => $amox->id,
            'supplier_id' => $supplierA->id,
            'batch_number' => 'ETH-AMOX-2601-04',
            'expiry_date' => now()->addDays(20)->toDateString(),
            'quantity_on_hand' => 0,
        ]);

        // Filter by product_id and supplier_id
        $this->getJson("/api/batches?product_id={$omep->id}&supplier_id={$supplierB->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $availableFar->id);

        // Status: available
        $this->getJson('/api/batches?status=available')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $availableSoon->id)
            ->assertJsonPath('data.1.id', $availableFar->id);

        // Status: expired
        $this->getJson('/api/batches?status=expired')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expired->id);

        // Status: depleted
        $this->getJson('/api/batches?status=depleted')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $depleted->id);

        // Expiring within 30 days (available only, excludes expired and depleted)
        $this->getJson('/api/batches?expiring_within_days=30')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $availableSoon->id);

        // Search by batch_number
        $this->getJson('/api/batches?search=ETH-OMEP-2602-01')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $availableFar->id);

        // Search by product SKU
        $this->getJson('/api/batches?search=OMEP-20')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $availableFar->id);
    }

    public function test_it_shows_a_single_batch_and_returns_404_when_missing(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Zemen Pharma Trading']);
        $product = Product::factory()->create(['name' => 'Amlodipine 5mg']);
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMLO-2601-01',
            'quantity_on_hand' => 60,
            'unit_cost' => 145.00,
        ]);

        $this->getJson("/api/batches/{$batch->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $batch->id)
            ->assertJsonPath('data.batch_number', 'ETH-AMLO-2601-01')
            ->assertJsonPath('data.quantity_on_hand', 60)
            ->assertJsonMissingPath('data.unit_cost')
            ->assertJsonPath('data.currency', 'ETB')
            ->assertJsonPath('data.product.name', 'Amlodipine 5mg')
            ->assertJsonPath('data.supplier.name', 'Zemen Pharma Trading');

        $this->actingAsRole('Pharmacist');
        $this->getJson("/api/batches/{$batch->id}")
            ->assertOk()
            ->assertJsonPath('data.unit_cost', '145.00');

        $this->getJson('/api/batches/999999')
            ->assertNotFound();
    }

    public function test_it_does_not_allow_direct_batch_writes(): void
    {
        $batch = Batch::factory()->create();

        $this->postJson('/api/batches', [])->assertMethodNotAllowed();
        $this->putJson("/api/batches/{$batch->id}", [])->assertMethodNotAllowed();
        $this->patchJson("/api/batches/{$batch->id}", [])->assertMethodNotAllowed();
        $this->deleteJson("/api/batches/{$batch->id}")->assertMethodNotAllowed();
    }
}
