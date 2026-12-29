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

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Administrator');
    }

    public function test_it_summarizes_stock_alerts_active_records_and_acquisition_valuations(): void
    {
        $antibiotics = Category::factory()->create(['name' => 'Antibiotics']);
        $antidiabetic = Category::factory()->create(['name' => 'Antidiabetic']);
        $antihypertensive = Category::factory()->create(['name' => 'Antihypertensive']);
        $activeSupplier = Supplier::factory()->create(['name' => 'Abyssinia Pharma Distributors']);
        Supplier::factory()->inactive()->create(['name' => 'Addis Med Wholesale']);

        $amoxicillin = Product::factory()->create([
            'category_id' => $antibiotics->id,
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMOX-500',
            'reorder_level' => 10,
        ]);
        $metformin = Product::factory()->create([
            'category_id' => $antidiabetic->id,
            'name' => 'Metformin 500mg',
            'generic_name' => 'Metformin',
            'sku' => 'METF-500',
            'reorder_level' => 10,
        ]);
        $amlodipine = Product::factory()->inactive()->create([
            'category_id' => $antihypertensive->id,
            'name' => 'Amlodipine 5mg',
            'generic_name' => 'Amlodipine',
            'sku' => 'AMLO-5',
            'reorder_level' => 10,
        ]);

        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => $activeSupplier->id,
            'batch_number' => 'ETH-AMOX-2606-01',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 4,
            'unit_cost' => 175.50,
        ]);
        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => $activeSupplier->id,
            'batch_number' => 'ETH-AMOX-2607-01',
            'expiry_date' => now()->addDays(30)->toDateString(),
            'quantity_on_hand' => 6,
            'unit_cost' => 200.00,
        ]);
        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => $activeSupplier->id,
            'batch_number' => 'ETH-AMOX-2506-01',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 3,
            'unit_cost' => 100.00,
        ]);
        Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2606-02',
            'expiry_date' => now()->addDays(5)->toDateString(),
            'quantity_on_hand' => 0,
            'unit_cost' => 175.50,
        ]);
        Batch::factory()->create([
            'product_id' => $metformin->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-METF-2608-01',
            'expiry_date' => now()->addDays(60)->toDateString(),
            'quantity_on_hand' => 12,
            'unit_cost' => 90.00,
        ]);
        Batch::factory()->create([
            'product_id' => $metformin->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-METF-2505-01',
            'expiry_date' => now()->subDays(5)->toDateString(),
            'quantity_on_hand' => 5,
            'unit_cost' => 80.00,
        ]);
        Batch::factory()->create([
            'product_id' => $metformin->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-METF-2504-01',
            'expiry_date' => now()->subDays(20)->toDateString(),
            'quantity_on_hand' => 0,
            'unit_cost' => 80.00,
        ]);
        Batch::factory()->create([
            'product_id' => $amlodipine->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMLO-2606-01',
            'expiry_date' => now()->addDays(10)->toDateString(),
            'quantity_on_hand' => 1,
            'unit_cost' => 50.00,
        ]);

        $this->getJson('/api/dashboard/summary?expiring_within_days=30')
            ->assertOk()
            ->assertJsonPath('data.expiring_within_days', 30)
            ->assertJsonPath('data.counts.active_products', 2)
            ->assertJsonPath('data.counts.active_suppliers', 1)
            ->assertJsonPath('data.counts.categories', 3)
            ->assertJsonPath('data.counts.low_stock_products', 1)
            ->assertJsonPath('data.counts.expiring_batches', 3)
            ->assertJsonPath('data.counts.expired_batches', 2)
            ->assertJsonPath('data.stock.physical_quantity', 31)
            ->assertJsonPath('data.stock.available_quantity', 23)
            ->assertJsonPath('data.stock.expired_quantity', 8)
            ->assertJsonPath('data.valuation.currency', 'ETB')
            ->assertJsonPath('data.valuation.physical', '3732.00')
            ->assertJsonPath('data.valuation.available', '3032.00')
            ->assertJsonPath('data.valuation.expired', '700.00');
    }

    public function test_it_returns_zero_totals_for_an_empty_inventory(): void
    {
        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.expiring_within_days', 30)
            ->assertJsonPath('data.counts.active_products', 0)
            ->assertJsonPath('data.counts.active_suppliers', 0)
            ->assertJsonPath('data.counts.categories', 0)
            ->assertJsonPath('data.counts.low_stock_products', 0)
            ->assertJsonPath('data.counts.expiring_batches', 0)
            ->assertJsonPath('data.counts.expired_batches', 0)
            ->assertJsonPath('data.stock.physical_quantity', 0)
            ->assertJsonPath('data.stock.available_quantity', 0)
            ->assertJsonPath('data.stock.expired_quantity', 0)
            ->assertJsonPath('data.valuation.physical', '0.00')
            ->assertJsonPath('data.valuation.available', '0.00')
            ->assertJsonPath('data.valuation.expired', '0.00');
    }

    public function test_it_validates_the_expiring_window(): void
    {
        $this->getJson('/api/dashboard/summary?expiring_within_days=-1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expiring_within_days']);
    }

    public function test_recent_stock_movements_are_newest_first_with_a_default_limit_of_ten(): void
    {
        $category = Category::factory()->create(['name' => 'Antibiotics']);
        $supplier = Supplier::factory()->create(['name' => 'Abyssinia Pharma Distributors']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMOX-500',
        ]);
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2606-01',
        ]);

        $idsByAge = [];
        for ($minutesAgo = 0; $minutesAgo < 12; $minutesAgo++) {
            $movement = StockMovement::factory()->create([
                'batch_id' => $batch->id,
                'type' => StockMovementType::In,
                'quantity' => 10,
                'quantity_before' => 20,
                'quantity_after' => 30,
                'created_at' => now()->subMinutes($minutesAgo),
            ]);
            $idsByAge[] = $movement->id;
        }

        $response = $this->getJson('/api/dashboard/recent-stock-movements');
        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.batch.product.name', 'Amoxicillin 500mg')
            ->assertJsonPath('data.0.batch.supplier.name', 'Abyssinia Pharma Distributors')
            ->assertJsonPath('data.0.quantity', 10);

        $expectedIds = array_slice($idsByAge, 0, 10);
        $this->assertSame($expectedIds, array_column($response->json('data'), 'id'));

        $this->getJson('/api/dashboard/recent-stock-movements?limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $idsByAge[0])
            ->assertJsonPath('data.1.id', $idsByAge[1]);
    }

    public function test_recent_stock_movements_return_an_empty_list_when_no_movements_exist(): void
    {
        $this->getJson('/api/dashboard/recent-stock-movements')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_recent_stock_movements_validate_the_limit(): void
    {
        $this->getJson('/api/dashboard/recent-stock-movements?limit=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['limit']);

        $this->getJson('/api/dashboard/recent-stock-movements?limit=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['limit']);
    }
}
