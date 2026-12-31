<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOutApiTest extends TestCase
{
    use RefreshDatabase;

    private User $storekeeper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storekeeper = $this->actingAsRole('Storekeeper');
    }

    public function test_it_deducts_stock_from_a_single_batch_and_records_a_positive_movement_quantity(): void
    {
        $product = Product::factory()->create();
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addDays(10)->toDateString(),
            'quantity_on_hand' => 20,
        ]);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 7,
            'reference' => 'SALE-100',
        ])->assertCreated()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.batch_id', $batch->id)
            ->assertJsonPath('data.0.type', 'out')
            ->assertJsonPath('data.0.reason', 'sale')
            ->assertJsonPath('data.0.user.id', $this->storekeeper->id)
            ->assertJsonPath('data.0.quantity', 7)
            ->assertJsonPath('data.0.quantity_before', 20)
            ->assertJsonPath('data.0.quantity_after', 13)
            ->assertJsonPath('data.0.reference', 'SALE-100');

        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'quantity_on_hand' => 13]);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'reason' => 'sale',
            'user_id' => $this->storekeeper->id,
        ]);
    }

    public function test_it_splits_stock_out_across_batches_in_fefo_order(): void
    {
        $product = Product::factory()->create();
        $later = Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-AMOX-2607-02',
            'expiry_date' => now()->addDays(30)->toDateString(),
            'quantity_on_hand' => 10,
        ]);
        $earlier = Batch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'ETH-AMOX-2606-01',
            'expiry_date' => now()->addDays(5)->toDateString(),
            'quantity_on_hand' => 4,
        ]);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 7,
        ])->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.batch_id', $earlier->id)
            ->assertJsonPath('data.0.quantity', 4)
            ->assertJsonPath('data.0.quantity_after', 0)
            ->assertJsonPath('data.1.batch_id', $later->id)
            ->assertJsonPath('data.1.quantity', 3)
            ->assertJsonPath('data.1.quantity_after', 7);
    }

    public function test_it_skips_expired_and_depleted_batches(): void
    {
        $product = Product::factory()->create();
        $expired = Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 50,
        ]);
        $depleted = Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addDays(2)->toDateString(),
            'quantity_on_hand' => 0,
        ]);
        $available = Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addDays(3)->toDateString(),
            'quantity_on_hand' => 8,
        ]);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertCreated()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.batch_id', $available->id);

        $this->assertDatabaseHas('batches', ['id' => $expired->id, 'quantity_on_hand' => 50]);
        $this->assertDatabaseHas('batches', ['id' => $depleted->id, 'quantity_on_hand' => 0]);
    }

    public function test_insufficient_stock_returns_422_without_changing_any_batch(): void
    {
        $product = Product::factory()->create();
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addDays(3)->toDateString(),
            'quantity_on_hand' => 5,
        ]);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 6,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'quantity_on_hand' => 5]);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_it_validates_stock_out_fields(): void
    {
        $this->postJson('/api/stock/out', [
            'product_id' => 999999,
            'quantity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id', 'quantity']);
    }

    public function test_it_records_a_structured_out_reason_and_rejects_unknown_reasons(): void
    {
        $product = Product::factory()->create();
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addDays(20)->toDateString(),
            'quantity_on_hand' => 10,
        ]);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 2,
            'reason' => 'damage',
            'notes' => 'Two broken ampoules removed',
        ])->assertCreated()
            ->assertJsonPath('data.0.reason', 'damage')
            ->assertJsonPath('data.0.user.id', $this->storekeeper->id);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 1,
            'reason' => 'other',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->postJson('/api/stock/out', [
            'product_id' => $product->id,
            'quantity' => 1,
            'reason' => 'expiry',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'quantity_on_hand' => 8]);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'reason' => 'damage',
            'user_id' => $this->storekeeper->id,
        ]);
    }
}
