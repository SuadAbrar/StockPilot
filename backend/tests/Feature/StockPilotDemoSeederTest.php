<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Database\Seeders\StockPilotDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class StockPilotDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_realistic_inventory_examples_and_consistent_movement_balances(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-19 12:00:00'));
        app(StockPilotDemoSeeder::class)->run();

        $this->assertSame(6, Category::query()->count());
        $this->assertSame(4, Supplier::query()->count());
        $this->assertSame(12, Product::query()->count());
        $this->assertSame(12, Batch::query()->count());
        $this->assertSame(24, StockMovement::query()->count());

        $amoxicillin = Product::query()->where('sku', 'GC-AMOX-500')->firstOrFail();
        $this->assertSame('Antibiotics', $amoxicillin->category->name);
        $this->assertSame('Amoxicillin', $amoxicillin->generic_name);
        $this->assertSame(12, (int) $amoxicillin->batches()->firstOrFail()->quantity_on_hand);

        $healthy = Product::query()->where('sku', 'GC-AZIT-250')->firstOrFail();
        $this->assertGreaterThan($healthy->reorder_level, (int) $healthy->batches()->firstOrFail()->quantity_on_hand);

        $zeroStockBatch = Product::query()->where('sku', 'GC-OSEL-75')->firstOrFail()->batches()->firstOrFail();
        $this->assertSame(0, (int) $zeroStockBatch->quantity_on_hand);

        $this->assertSame(2, Batch::query()->expiringWithin(30)->count());

        $expiredBatch = Product::query()->where('sku', 'GC-LISI-10')->firstOrFail()->batches()->firstOrFail();
        $this->assertTrue($expiredBatch->expiry_date->isBefore(today()));

        foreach (Batch::query()->with('stockMovements')->get() as $batch) {
            $movements = $batch->stockMovements->sortBy('created_at')->sortBy('id');
            $this->assertNotEmpty($movements);

            $runningBalance = 0;

            foreach ($movements as $movement) {
                $this->assertSame($runningBalance, (int) $movement->quantity_before);
                $quantity = (int) $movement->quantity;
                $runningBalance = match ($movement->type) {
                    StockMovementType::In => $runningBalance + $quantity,
                    StockMovementType::Out => $runningBalance - $quantity,
                    StockMovementType::Adjustment => $runningBalance + $quantity,
                };
                $this->assertSame($runningBalance, (int) $movement->quantity_after);
            }

            $this->assertSame($runningBalance, (int) $batch->quantity_on_hand);
        }
    }

    public function test_reseeding_does_not_duplicate_records_or_reset_later_stock_movements(): void
    {
        $seeder = app(StockPilotDemoSeeder::class);
        $seeder->run();

        $batch = Batch::query()->where('batch_number', 'GC-AMOX-2701-01')->firstOrFail();
        StockMovement::query()->create([
            'batch_id' => $batch->id,
            'type' => StockMovementType::Out,
            'quantity' => 2,
            'quantity_before' => 12,
            'quantity_after' => 10,
            'reference' => 'DEMO-VERIFY-SUBSEQUENT-ISSUE',
            'notes' => 'Represents inventory activity after initial seeding.',
            'created_at' => '2026-12-18 10:00:00',
        ]);
        $batch->update(['quantity_on_hand' => 10]);

        $countsBeforeReseed = [
            Category::query()->count(),
            Supplier::query()->count(),
            Product::query()->count(),
            Batch::query()->count(),
            StockMovement::query()->count(),
        ];

        $seeder->run();

        $this->assertSame($countsBeforeReseed, [
            Category::query()->count(),
            Supplier::query()->count(),
            Product::query()->count(),
            Batch::query()->count(),
            StockMovement::query()->count(),
        ]);
        $this->assertSame(10, (int) $batch->fresh()->quantity_on_hand);
        $this->assertSame(10, (int) $batch->stockMovements()->latest('id')->firstOrFail()->quantity_after);
    }

    public function test_it_refuses_to_seed_demo_inventory_outside_local_or_testing(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->expectException(RuntimeException::class);

        app(StockPilotDemoSeeder::class)->run();
    }
}
