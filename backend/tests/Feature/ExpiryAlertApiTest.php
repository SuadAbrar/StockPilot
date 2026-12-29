<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpiryAlertApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Storekeeper');
    }

    public function test_expiring_alert_includes_today_and_the_inclusive_cutoff_but_excludes_later_expired_and_depleted_batches(): void
    {
        $product = Product::factory()->create([
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMOX-500',
            'generic_name' => 'Amoxicillin',
        ]);
        $supplier = Supplier::factory()->create(['name' => 'Abyssinia Pharma Distributors']);

        $today = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2606-01',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 24,
        ]);
        $cutoff = Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-AMOX-2607-01',
            'expiry_date' => now()->addDays(30)->toDateString(),
            'quantity_on_hand' => 16,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-AMOX-2608-01',
            'expiry_date' => now()->addDays(31)->toDateString(),
            'quantity_on_hand' => 40,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-AMOX-2506-01',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 12,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-AMOX-2606-02',
            'expiry_date' => now()->addDays(5)->toDateString(),
            'quantity_on_hand' => 0,
        ]);

        $this->getJson('/api/alerts/expiring?within_days=30&per_page=10')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $today->id)
            ->assertJsonPath('data.0.is_expired', false)
            ->assertJsonPath('data.0.days_until_expiry', 0)
            ->assertJsonPath('data.0.quantity_on_hand', 24)
            ->assertJsonPath('data.0.product.name', 'Amoxicillin 500mg')
            ->assertJsonPath('data.0.supplier.name', 'Abyssinia Pharma Distributors')
            ->assertJsonPath('data.1.id', $cutoff->id)
            ->assertJsonPath('data.1.days_until_expiry', 30);
    }

    public function test_expiring_alert_accepts_a_zero_day_window_and_product_filter(): void
    {
        $amoxicillin = Product::factory()->create(['sku' => 'AMOX-500']);
        $omeprazole = Product::factory()->create(['sku' => 'OMEP-20', 'name' => 'Omeprazole 20mg']);
        $todayBatch = Batch::factory()->create([
            'product_id' => $amoxicillin->id,
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 5,
        ]);
        Batch::factory()->create([
            'product_id' => $omeprazole->id,
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 8,
        ]);

        $this->getJson('/api/alerts/expiring?within_days=0&product_id='.$amoxicillin->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $todayBatch->id)
            ->assertJsonPath('data.0.days_until_expiry', 0);
    }

    public function test_expired_alert_includes_only_batches_before_today_with_positive_stock(): void
    {
        $product = Product::factory()->create(['name' => 'Paracetamol 500mg', 'sku' => 'PARA-500']);
        $expired = Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-PARA-2506-01',
            'expiry_date' => now()->subDays(3)->toDateString(),
            'quantity_on_hand' => 9,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-PARA-2606-01',
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 10,
        ]);
        Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-PARA-2505-01',
            'expiry_date' => now()->subDays(10)->toDateString(),
            'quantity_on_hand' => 0,
        ]);

        $this->getJson('/api/alerts/expired?product_id='.$product->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expired->id)
            ->assertJsonPath('data.0.is_expired', true)
            ->assertJsonPath('data.0.days_until_expiry', -3)
            ->assertJsonPath('data.0.quantity_on_hand', 9);
    }

    public function test_alerts_return_empty_pages_when_no_batches_match(): void
    {
        $this->getJson('/api/alerts/expiring')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/alerts/expired')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_expiry_alerts_validate_window_product_and_page_size(): void
    {
        $this->getJson('/api/alerts/expiring?within_days=-1&product_id=999999&per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['within_days', 'product_id', 'per_page']);

        $this->getJson('/api/alerts/expired?product_id=999999&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id', 'per_page']);
    }
}
