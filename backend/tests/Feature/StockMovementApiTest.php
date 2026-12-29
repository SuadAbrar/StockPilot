<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole('Pharmacist');
    }

    public function test_it_lists_movements_newest_first_and_filters_by_product_batch_type_and_dates(): void
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $batchA = Batch::factory()->create(['product_id' => $productA->id]);
        $batchB = Batch::factory()->create(['product_id' => $productB->id]);

        $older = StockMovement::factory()->create([
            'batch_id' => $batchA->id,
            'type' => 'in',
            'created_at' => '2026-12-01 10:00:00',
        ]);
        $newer = StockMovement::factory()->create([
            'batch_id' => $batchA->id,
            'type' => 'out',
            'created_at' => '2026-12-03 10:00:00',
        ]);
        StockMovement::factory()->create([
            'batch_id' => $batchB->id,
            'type' => 'adjustment',
            'created_at' => '2026-12-04 10:00:00',
        ]);

        $this->getJson('/api/stock-movements?product_id='.$productA->id.'&batch_id='.$batchA->id.'&type=out&from_date=2026-12-02&to_date=2026-12-03')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/stock-movements?product_id='.$productA->id.'&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/stock-movements?page=2&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newer->id);

        $this->getJson('/api/stock-movements?page=3&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $older->id);
    }

    public function test_it_rejects_invalid_movement_filters(): void
    {
        $this->getJson('/api/stock-movements?type=unknown&per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'per_page']);
    }

    public function test_it_adds_stock_with_a_positive_adjustment_delta(): void
    {
        $batch = Batch::factory()->create(['quantity_on_hand' => 10]);

        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $batch->id,
            'quantity' => 5,
            'notes' => 'Physical count found five additional units.',
            'reference' => 'COUNT-001',
        ])->assertCreated()
            ->assertJsonPath('data.batch.quantity_on_hand', 15)
            ->assertJsonPath('data.movement.type', 'adjustment')
            ->assertJsonPath('data.movement.quantity', 5)
            ->assertJsonPath('data.movement.quantity_before', 10)
            ->assertJsonPath('data.movement.quantity_after', 15)
            ->assertJsonPath('data.movement.notes', 'Physical count found five additional units.');
    }

    public function test_it_removes_stock_with_a_negative_adjustment_delta(): void
    {
        $batch = Batch::factory()->create(['quantity_on_hand' => 10]);

        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $batch->id,
            'quantity' => -4,
            'notes' => 'Damaged goods disposal.',
        ])->assertCreated()
            ->assertJsonPath('data.batch.quantity_on_hand', 6)
            ->assertJsonPath('data.movement.quantity', -4)
            ->assertJsonPath('data.movement.quantity_before', 10)
            ->assertJsonPath('data.movement.quantity_after', 6);
    }

    public function test_it_rejects_adjustments_that_would_make_stock_negative(): void
    {
        $batch = Batch::factory()->create(['quantity_on_hand' => 3]);

        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $batch->id,
            'quantity' => -4,
            'notes' => 'Invalid physical count correction.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'quantity_on_hand' => 3]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_it_requires_a_nonzero_adjustment_and_notes(): void
    {
        $batch = Batch::factory()->create();

        $this->postJson('/api/stock/adjustments', [
            'batch_id' => $batch->id,
            'quantity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity', 'notes']);
    }

    public function test_movement_history_is_read_only(): void
    {
        $movement = StockMovement::factory()->create();

        $this->postJson('/api/stock-movements', [])->assertMethodNotAllowed();
        $this->putJson('/api/stock-movements/'.$movement->id, [])->assertNotFound();
        $this->deleteJson('/api/stock-movements/'.$movement->id)->assertNotFound();
    }
}
