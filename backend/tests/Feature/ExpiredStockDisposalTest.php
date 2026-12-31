<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ExpiredStockDisposalTest extends TestCase
{
    use RefreshDatabase;

    private User $pharmacist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist = $this->actingAsRole('Pharmacist');
    }

    public function test_it_disposes_part_of_an_expired_batch_and_records_an_attributed_out_movement(): void
    {
        $product = Product::factory()->create();
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->subDays(3)->toDateString(),
            'quantity_on_hand' => 12,
        ]);

        $this->postJson('/api/expired-stock/dispose', [
            'batch_id' => $batch->id,
            'quantity' => 4,
            'reference' => 'DISPOSAL-001',
            'notes' => 'Removed from dispensary shelf and recorded for incineration.',
        ])->assertCreated()
            ->assertJsonPath('data.batch.id', $batch->id)
            ->assertJsonPath('data.batch.quantity_on_hand', 8)
            ->assertJsonPath('data.movement.batch_id', $batch->id)
            ->assertJsonPath('data.movement.type', 'out')
            ->assertJsonPath('data.movement.reason', 'expiry')
            ->assertJsonPath('data.movement.quantity', 4)
            ->assertJsonPath('data.movement.quantity_before', 12)
            ->assertJsonPath('data.movement.quantity_after', 8)
            ->assertJsonPath('data.movement.reference', 'DISPOSAL-001')
            ->assertJsonPath('data.movement.user.id', $this->pharmacist->id)
            ->assertJsonPath('data.movement.user.name', $this->pharmacist->name);

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'quantity_on_hand' => 8,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'type' => 'out',
            'reason' => 'expiry',
            'quantity' => 4,
            'quantity_before' => 12,
            'quantity_after' => 8,
            'user_id' => $this->pharmacist->id,
        ]);
    }

    public function test_it_disposes_the_remaining_quantity_and_clears_the_batch_from_expired_alerts(): void
    {
        $batch = Batch::factory()->create([
            'expiry_date' => now()->subDay()->toDateString(),
            'quantity_on_hand' => 5,
        ]);

        $this->getJson('/api/alerts/expired')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->postJson('/api/expired-stock/dispose', [
            'batch_id' => $batch->id,
            'quantity' => 5,
        ])->assertCreated()
            ->assertJsonPath('data.batch.quantity_on_hand', 0)
            ->assertJsonPath('data.movement.quantity_before', 5)
            ->assertJsonPath('data.movement.quantity_after', 0);

        $this->getJson('/api/alerts/expired')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_it_rejects_non_expired_batches_including_batches_expiring_today(): void
    {
        $expiringToday = Batch::factory()->create([
            'expiry_date' => now()->toDateString(),
            'quantity_on_hand' => 9,
        ]);
        $future = Batch::factory()->create([
            'expiry_date' => now()->addDays(30)->toDateString(),
            'quantity_on_hand' => 9,
        ]);

        foreach ([$expiringToday, $future] as $batch) {
            $this->postJson('/api/expired-stock/dispose', [
                'batch_id' => $batch->id,
                'quantity' => 1,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors(['batch_id']);

            $this->assertDatabaseHas('batches', [
                'id' => $batch->id,
                'quantity_on_hand' => 9,
            ]);
        }

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_it_rejects_invalid_disposal_quantities_and_unknown_batches(): void
    {
        $batch = Batch::factory()->create([
            'expiry_date' => now()->subDays(2)->toDateString(),
            'quantity_on_hand' => 3,
        ]);

        $this->postJson('/api/expired-stock/dispose', [
            'batch_id' => $batch->id,
            'quantity' => 4,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->postJson('/api/expired-stock/dispose', [
            'batch_id' => $batch->id,
            'quantity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->postJson('/api/expired-stock/dispose', [
            'batch_id' => 999999,
            'quantity' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['batch_id']);

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'quantity_on_hand' => 3,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_it_rolls_back_batch_changes_when_disposal_movement_creation_fails(): void
    {
        $batch = Batch::factory()->create([
            'expiry_date' => now()->subDays(4)->toDateString(),
            'quantity_on_hand' => 10,
        ]);

        StockMovement::creating(function (): void {
            throw new RuntimeException('Simulated disposal ledger failure');
        });

        try {
            $this->withoutExceptionHandling();
            $this->postJson('/api/expired-stock/dispose', [
                'batch_id' => $batch->id,
                'quantity' => 4,
            ]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated disposal ledger failure', $exception->getMessage());
        } finally {
            StockMovement::flushEventListeners();
        }

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'quantity_on_hand' => 10,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
