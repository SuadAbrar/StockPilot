<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryReportApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Pharmacist');
    }

    public function test_stock_level_report_applies_the_exact_non_overlapping_status_rules(): void
    {
        $antibiotics = Category::factory()->create(['name' => 'Antibiotics']);
        $antidiabetic = Category::factory()->create(['name' => 'Antidiabetic']);
        $outOfStock = Product::factory()->create([
            'category_id' => $antibiotics->id,
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMOX-500',
            'reorder_level' => 10,
        ]);
        $lowStock = Product::factory()->create([
            'category_id' => $antibiotics->id,
            'name' => 'Azithromycin 250mg',
            'generic_name' => 'Azithromycin',
            'unit' => 'tablet',
            'sku' => 'AZIT-250',
            'selling_price' => 380.00,
            'reorder_level' => 5,
        ]);
        $inStock = Product::factory()->create([
            'category_id' => $antidiabetic->id,
            'name' => 'Metformin 500mg',
            'generic_name' => 'Metformin',
            'unit' => 'tablet',
            'sku' => 'METF-500',
            'selling_price' => 120.00,
            'reorder_level' => 5,
        ]);

        Batch::factory()->create([
            'product_id' => $lowStock->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AZIT-2606-01',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 5,
            'unit_cost' => 250.00,
        ]);
        Batch::factory()->create([
            'product_id' => $lowStock->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AZIT-2506-01',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 2,
            'unit_cost' => 200.00,
        ]);
        Batch::factory()->create([
            'product_id' => $inStock->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-METF-2606-01',
            'expiry_date' => now()->addDays(30)->toDateString(),
            'quantity_on_hand' => 6,
            'unit_cost' => 90.00,
        ]);

        $response = $this->getJson('/api/reports/stock-levels?per_page=10');
        $response->assertOk()->assertJsonCount(3, 'data');
        $rows = collect($response->json('data'))->keyBy('id');

        $this->assertSame('out_of_stock', $rows[$outOfStock->id]['stock_status']);
        $this->assertSame(0, $rows[$outOfStock->id]['available_stock']);
        $this->assertSame('Antibiotics', $rows[$outOfStock->id]['category']['name']);
        $this->assertSame('low_stock', $rows[$lowStock->id]['stock_status']);
        $this->assertSame(5, $rows[$lowStock->id]['available_stock']);
        $this->assertSame(7, $rows[$lowStock->id]['physical_stock']);
        $this->assertSame(2, $rows[$lowStock->id]['expired_stock']);
        $this->assertSame('in_stock', $rows[$inStock->id]['stock_status']);
        $this->assertSame(6, $rows[$inStock->id]['available_stock']);

        $this->getJson('/api/reports/stock-levels?status=low_stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lowStock->id);
        $this->getJson('/api/reports/stock-levels?status=in_stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inStock->id);
        $this->getJson('/api/reports/stock-levels?status=out_of_stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $outOfStock->id);
    }

    public function test_stock_level_report_filters_by_status_category_active_search_and_page_size(): void
    {
        $antibiotics = Category::factory()->create(['name' => 'Antibiotics']);
        $antacid = Category::factory()->create(['name' => 'Antacid']);
        $active = Product::factory()->create([
            'category_id' => $antibiotics->id,
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'sku' => 'AMOX-500',
            'reorder_level' => 0,
        ]);
        Product::factory()->inactive()->create([
            'category_id' => $antibiotics->id,
            'name' => 'Azithromycin 250mg',
            'generic_name' => 'Azithromycin',
            'sku' => 'AZIT-250',
        ]);
        Product::factory()->create([
            'category_id' => $antacid->id,
            'name' => 'Omeprazole 20mg',
            'generic_name' => 'Omeprazole',
            'sku' => 'OMEP-20',
        ]);

        $this->getJson('/api/reports/stock-levels?status=out_of_stock&category_id='.$antibiotics->id.'&active=true&search=Amoxicillin&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.stock_status', 'out_of_stock')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.per_page', 1);

        $this->getJson('/api/reports/stock-levels?active=false')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'AZIT-250');
    }

    public function test_inventory_valuation_aggregates_acquisition_cost_by_product_and_stock_status(): void
    {
        $category = Category::factory()->create(['name' => 'Antibiotics']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'sku' => 'AMOX-500',
            'selling_price' => 999.00,
        ]);

        Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2606-01',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 4,
            'unit_cost' => 10.00,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2506-01',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 2,
            'unit_cost' => 5.00,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2607-01',
            'expiry_date' => now()->addDays(30)->toDateString(),
            'quantity_on_hand' => 0,
            'unit_cost' => 50.00,
        ]);

        $this->getJson('/api/reports/inventory-valuation?category_id='.$category->id.'&active=true&search=Amoxicillin')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.category.name', 'Antibiotics')
            ->assertJsonPath('data.0.physical_stock', 6)
            ->assertJsonPath('data.0.physical_unit_cost', '8.33')
            ->assertJsonPath('data.0.physical_valuation', '50.00')
            ->assertJsonPath('data.0.available_stock', 4)
            ->assertJsonPath('data.0.available_unit_cost', '10.00')
            ->assertJsonPath('data.0.available_valuation', '40.00')
            ->assertJsonPath('data.0.expired_stock', 2)
            ->assertJsonPath('data.0.expired_unit_cost', '5.00')
            ->assertJsonPath('data.0.expired_valuation', '10.00')
            ->assertJsonPath('data.0.currency', 'ETB');
    }

    public function test_inventory_reports_return_empty_pages_and_zero_valuations(): void
    {
        $this->getJson('/api/reports/stock-levels')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $product = Product::factory()->create([
            'name' => 'Omeprazole 20mg',
            'sku' => 'OMEP-20',
        ]);
        $this->getJson('/api/reports/inventory-valuation')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.physical_stock', 0)
            ->assertJsonPath('data.0.physical_unit_cost', null)
            ->assertJsonPath('data.0.physical_valuation', '0.00')
            ->assertJsonPath('data.0.available_stock', 0)
            ->assertJsonPath('data.0.expired_stock', 0);
    }

    public function test_inventory_report_filters_are_validated(): void
    {
        $this->getJson('/api/reports/stock-levels?status=unknown&category_id=999999&per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'category_id', 'per_page']);

        $this->getJson('/api/reports/inventory-valuation?active=perhaps&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['active', 'per_page']);
    }

    public function test_stock_movement_report_groups_totals_by_product_and_type_over_inclusive_dates(): void
    {
        $category = Category::factory()->create(['name' => 'Antibiotics']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMOX-500',
        ]);
        $otherProduct = Product::factory()->create([
            'name' => 'Paracetamol 500mg',
            'sku' => 'PARA-500',
        ]);
        $batch = Batch::factory()->create(['product_id' => $product->id, 'supplier_id' => null]);
        $otherBatch = Batch::factory()->create(['product_id' => $otherProduct->id, 'supplier_id' => null]);
        $fromDate = now()->subDays(2)->toDateString();
        $toDate = now()->toDateString();

        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'type' => 'in',
            'quantity' => 10,
            'created_at' => $fromDate.' 00:00:00',
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'type' => 'in',
            'quantity' => 7,
            'created_at' => now()->subDay(),
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'type' => 'out',
            'quantity' => 5,
            'created_at' => $toDate.' 23:59:00',
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'type' => 'adjustment',
            'quantity' => 3,
            'created_at' => now()->subDay(),
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'type' => 'adjustment',
            'quantity' => -1,
            'created_at' => now()->subDay(),
        ]);
        StockMovement::factory()->create([
            'batch_id' => $otherBatch->id,
            'type' => 'out',
            'quantity' => 4,
            'created_at' => now()->subDay(),
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'type' => 'in',
            'quantity' => 100,
            'created_at' => now()->subDays(3),
        ]);

        $response = $this->getJson('/api/reports/stock-movements?from_date='.$fromDate.'&to_date='.$toDate.'&per_page=10');
        $response->assertOk()
            ->assertJsonPath('date_range.from_date', $fromDate)
            ->assertJsonPath('date_range.to_date', $toDate)
            ->assertJsonCount(4, 'data');

        $rows = collect($response->json('data'))->keyBy(fn (array $row) => $row['product']['sku'].'-'.$row['type']);
        $this->assertSame(17, $rows['AMOX-500-in']['quantity_total']);
        $this->assertSame(5, $rows['AMOX-500-out']['quantity_total']);
        $this->assertSame(2, $rows['AMOX-500-adjustment']['quantity_total']);
        $this->assertSame(4, $rows['PARA-500-out']['quantity_total']);
        $this->assertSame('Antibiotics', $rows['AMOX-500-in']['product']['category']['name']);
    }

    public function test_stock_movement_report_defaults_to_thirty_inclusive_days_and_handles_one_sided_dates(): void
    {
        $product = Product::factory()->create(['name' => 'Omeprazole 20mg', 'sku' => 'OMEP-20']);
        $batch = Batch::factory()->create(['product_id' => $product->id, 'supplier_id' => null]);
        $today = now()->toDateString();
        $defaultFrom = now()->subDays(29)->toDateString();

        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'quantity' => 1,
            'created_at' => $defaultFrom.' 00:00:00',
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'quantity' => 2,
            'created_at' => now()->subDays(30),
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batch->id,
            'quantity' => 3,
            'created_at' => $today.' 23:59:00',
        ]);

        $this->getJson('/api/reports/stock-movements')
            ->assertOk()
            ->assertJsonPath('date_range.from_date', $defaultFrom)
            ->assertJsonPath('date_range.to_date', $today)
            ->assertJsonPath('data.0.quantity_total', 4);

        $this->getJson('/api/reports/stock-movements?from_date='.$defaultFrom)
            ->assertOk()
            ->assertJsonPath('date_range.from_date', $defaultFrom)
            ->assertJsonPath('date_range.to_date', $today)
            ->assertJsonPath('data.0.quantity_total', 4);

        $this->getJson('/api/reports/stock-movements?to_date='.$today)
            ->assertOk()
            ->assertJsonPath('date_range.from_date', $defaultFrom)
            ->assertJsonPath('date_range.to_date', $today)
            ->assertJsonPath('data.0.quantity_total', 4);
    }

    public function test_stock_movement_report_validates_date_ranges_and_date_formats(): void
    {
        $this->getJson('/api/reports/stock-movements?from_date=2026-12-18&to_date=2026-12-17')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from_date']);

        $this->getJson('/api/reports/stock-movements?from_date=not-a-date')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from_date']);
    }

    public function test_expiry_report_classifies_batches_and_excludes_depleted_stock(): void
    {
        $product = Product::factory()->create([
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMOX-500',
            'generic_name' => 'Amoxicillin',
        ]);
        $supplier = Supplier::factory()->create(['name' => 'Abyssinia Pharma Distributors']);
        $expired = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2506-01',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 5,
        ]);
        $today = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2612-01',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 8,
        ]);
        $cutoff = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2701-01',
            'expiry_date' => now()->addDays(30)->toDateString(),
            'quantity_on_hand' => 12,
        ]);
        $future = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2702-01',
            'expiry_date' => now()->addDays(31)->toDateString(),
            'quantity_on_hand' => 20,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2505-01',
            'expiry_date' => now()->subDays(10)->toDateString(),
            'quantity_on_hand' => 0,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2701-02',
            'expiry_date' => now()->addDays(5)->toDateString(),
            'quantity_on_hand' => 0,
        ]);

        $response = $this->getJson('/api/reports/expiry?within_days=30&per_page=10');
        $response->assertOk()
            ->assertJsonPath('within_days', 30)
            ->assertJsonCount(4, 'data');
        $rows = collect($response->json('data'))->keyBy('id');

        $this->assertSame('expired', $rows[$expired->id]['expiry_status']);
        $this->assertSame('expiring', $rows[$today->id]['expiry_status']);
        $this->assertSame(0, $rows[$today->id]['days_until_expiry']);
        $this->assertSame('Abyssinia Pharma Distributors', $rows[$expired->id]['supplier']['name']);
        $this->assertSame('Amoxicillin 500mg', $rows[$expired->id]['product']['name']);
        $this->assertSame('expiring', $rows[$cutoff->id]['expiry_status']);
        $this->assertSame(30, $rows[$cutoff->id]['days_until_expiry']);
        $this->assertSame('not_expired', $rows[$future->id]['expiry_status']);

        $this->getJson('/api/reports/expiry?status=expiring&within_days=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $today->id);
        $this->getJson('/api/reports/expiry?status=expired')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expired->id);
        $this->getJson('/api/reports/expiry?status=not_expired')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_expiry_report_filters_by_product_and_returns_empty_when_no_batches_match(): void
    {
        $amoxicillin = Product::factory()->create(['sku' => 'AMOX-500']);
        $omeprazole = Product::factory()->create(['sku' => 'OMEP-20', 'name' => 'Omeprazole 20mg']);
        $batch = Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2701-01',
            'expiry_date' => now()->addDays(10)->toDateString(),
            'quantity_on_hand' => 3,
        ]);
        Batch::factory()->create([
            'product_id' => $omeprazole->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-OMEP-2701-01',
            'expiry_date' => now()->addDays(10)->toDateString(),
            'quantity_on_hand' => 4,
        ]);

        $this->getJson('/api/reports/expiry?product_id='.$amoxicillin->id.'&status=not_expired&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $batch->id)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.per_page', 1);

        $this->getJson('/api/reports/expiry?product_id='.$amoxicillin->id.'&status=expired')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_expiry_report_validates_status_window_product_and_page_size(): void
    {
        $this->getJson('/api/reports/expiry?status=unknown&within_days=-1&product_id=999999&per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'within_days', 'product_id', 'per_page']);
    }
}
