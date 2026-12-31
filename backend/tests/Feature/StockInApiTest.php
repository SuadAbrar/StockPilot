<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class StockInApiTest extends TestCase
{
    use RefreshDatabase;

    private User $storekeeper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storekeeper = $this->actingAsRole('Storekeeper');
    }

    public function test_it_creates_a_new_batch_and_initial_stock_in_movement(): void
    {
        $category = Category::factory()->create(['name' => 'Antibiotics']);
        $supplier = Supplier::factory()->create(['name' => 'Abyssinia Pharma Distributors']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
            'selling_price' => 245.00,
        ]);

        $expiryDate = now()->addMonths(12)->toDateString();
        $receivedAt = now()->subDay()->toDateString();

        $response = $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => '  ETH-AMOX-2606-01  ',
            'expiry_date' => $expiryDate,
            'quantity' => 100,
            'unit_cost' => 175.50,
            'received_at' => $receivedAt,
            'reference' => 'PO-2026-001',
            'notes' => 'Received at GreenCross main store',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.batch.product_id', $product->id)
            ->assertJsonPath('data.batch.supplier_id', $supplier->id)
            ->assertJsonPath('data.batch.batch_number', 'ETH-AMOX-2606-01')
            ->assertJsonPath('data.batch.expiry_date', $expiryDate)
            ->assertJsonPath('data.batch.quantity_on_hand', 100)
            ->assertJsonMissingPath('data.batch.unit_cost')
            ->assertJsonPath('data.batch.currency', 'ETB')
            ->assertJsonPath('data.batch.received_at', $receivedAt)
            ->assertJsonPath('data.batch.product.physical_stock', 100)
            ->assertJsonPath('data.batch.product.available_stock', 100)
            ->assertJsonPath('data.movement.type', StockMovementType::In->value)
            ->assertJsonPath('data.movement.reason', null)
            ->assertJsonPath('data.movement.user.id', $this->storekeeper->id)
            ->assertJsonPath('data.movement.quantity', 100)
            ->assertJsonPath('data.movement.quantity_before', 0)
            ->assertJsonPath('data.movement.quantity_after', 100)
            ->assertJsonPath('data.movement.reference', 'PO-2026-001');

        $this->assertDatabaseHas('batches', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2606-01',
            'quantity_on_hand' => 100,
            'received_at' => $receivedAt,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'type' => 'in',
            'quantity' => 100,
            'quantity_before' => 0,
            'quantity_after' => 100,
            'reference' => 'PO-2026-001',
            'user_id' => $this->storekeeper->id,
        ]);
    }

    public function test_it_tops_up_matching_existing_batch_and_preserves_original_received_at(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Addis Med Wholesale']);
        $product = Product::factory()->create(['selling_price' => 320.00]);
        $expiryDate = now()->addMonths(8)->toDateString();
        $originalReceivedAt = now()->subDays(10)->toDateString();

        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2604-10',
            'expiry_date' => $expiryDate,
            'quantity_on_hand' => 50,
            'unit_cost' => 210.00,
            'received_at' => $originalReceivedAt,
        ]);

        $response = $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2604-10',
            'expiry_date' => $expiryDate,
            'quantity' => 30,
            'unit_cost' => 210.00,
            'received_at' => now()->toDateString(),
            'reference' => 'PO-2026-002',
            'notes' => 'Second delivery same batch',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.batch.id', $batch->id)
            ->assertJsonPath('data.batch.quantity_on_hand', 80)
            ->assertJsonPath('data.batch.received_at', $originalReceivedAt)
            ->assertJsonPath('data.movement.batch_id', $batch->id)
            ->assertJsonPath('data.movement.type', 'in')
            ->assertJsonPath('data.movement.quantity', 30)
            ->assertJsonPath('data.movement.quantity_before', 50)
            ->assertJsonPath('data.movement.quantity_after', 80);

        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'quantity_on_hand' => 80,
            'received_at' => $originalReceivedAt,
        ]);
    }

    public function test_it_populates_null_supplier_id_and_preserves_existing_supplier_when_omitted(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Sheba Medical Supplies']);
        $product = Product::factory()->create();
        $expiryDate = now()->addMonths(6)->toDateString();

        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => null,
            'batch_number' => 'ETH-AMOX-2607-02',
            'expiry_date' => $expiryDate,
            'quantity_on_hand' => 20,
            'unit_cost' => 150.00,
        ]);

        // Populate previously null supplier_id
        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'ETH-AMOX-2607-02',
            'expiry_date' => $expiryDate,
            'quantity' => 10,
            'unit_cost' => 150.00,
        ])->assertCreated()
            ->assertJsonPath('data.batch.supplier_id', $supplier->id)
            ->assertJsonPath('data.batch.quantity_on_hand', 30);

        // Omitting supplier_id on subsequent receipt preserves existing supplier_id
        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'batch_number' => 'ETH-AMOX-2607-02',
            'expiry_date' => $expiryDate,
            'quantity' => 5,
            'unit_cost' => 150.00,
        ])->assertCreated()
            ->assertJsonPath('data.batch.supplier_id', $supplier->id)
            ->assertJsonPath('data.batch.quantity_on_hand', 35);
    }

    public function test_it_returns_422_when_duplicate_batch_conflicts_on_expiry_unit_cost_or_supplier(): void
    {
        $supplierA = Supplier::factory()->create(['name' => 'Zemen Pharma Trading']);
        $supplierB = Supplier::factory()->create(['name' => 'Entoto Health Supply']);
        $product = Product::factory()->create();
        $expiryDate = now()->addMonths(9)->toDateString();

        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'supplier_id' => $supplierA->id,
            'batch_number' => 'ETH-AMOX-2603-04',
            'expiry_date' => $expiryDate,
            'quantity_on_hand' => 40,
            'unit_cost' => 180.00,
        ]);

        // Differing expiry_date
        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplierA->id,
            'batch_number' => 'ETH-AMOX-2603-04',
            'expiry_date' => now()->addMonths(10)->toDateString(),
            'quantity' => 10,
            'unit_cost' => 180.00,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['expiry_date']);

        // Differing unit_cost
        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplierA->id,
            'batch_number' => 'ETH-AMOX-2603-04',
            'expiry_date' => $expiryDate,
            'quantity' => 10,
            'unit_cost' => 195.00,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['unit_cost']);

        // Differing supplier_id
        $this->postJson('/api/stock/in', [
            'product_id' => $product->id,
            'supplier_id' => $supplierB->id,
            'batch_number' => 'ETH-AMOX-2603-04',
            'expiry_date' => $expiryDate,
            'quantity' => 10,
            'unit_cost' => 180.00,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['supplier_id']);

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'quantity_on_hand' => 40,
            'supplier_id' => $supplierA->id,
            'unit_cost' => 180.00,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_it_validates_stock_in_request_fields(): void
    {
        $this->postJson('/api/stock/in', [
            'product_id' => 999999,
            'batch_number' => '',
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity' => 0,
            'unit_cost' => -5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'product_id',
                'batch_number',
                'expiry_date',
                'quantity',
                'unit_cost',
            ]);
    }

    public function test_it_rolls_back_batch_changes_when_movement_creation_fails(): void
    {
        $product = Product::factory()->create();

        StockMovement::creating(function (): void {
            throw new RuntimeException('Simulated ledger failure');
        });

        try {
            $this->withoutExceptionHandling();
            $this->postJson('/api/stock/in', [
                'product_id' => $product->id,
                'batch_number' => 'ETH-AMOX-2612-05',
                'expiry_date' => now()->addMonths(6)->toDateString(),
                'quantity' => 25,
                'unit_cost' => 120.00,
            ]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated ledger failure', $e->getMessage());
        } finally {
            StockMovement::flushEventListeners();
        }

        $this->assertDatabaseCount('batches', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
