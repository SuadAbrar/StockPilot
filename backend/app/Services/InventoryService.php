<?php

namespace App\Services;

use App\Enums\StockMovementReason;
use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Apply a signed stock correction to one batch and append its ledger entry atomically.
     *
     * @param  array<string, mixed>  $data
     * @return array{batch: Batch, movement: StockMovement}
     */
    public function adjust(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId): array {
            $batch = Batch::query()
                ->whereKey($data['batch_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $quantityBefore = (int) $batch->quantity_on_hand;
            $delta = (int) $data['quantity'];
            $quantityAfter = $quantityBefore + $delta;

            if ($quantityAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => ['The adjustment cannot reduce stock below zero.'],
                ]);
            }

            $batch->quantity_on_hand = $quantityAfter;
            $batch->save();

            $movement = StockMovement::create([
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovementType::Adjustment,
                'reason' => $data['reason'] ?? StockMovementReason::StockCountCorrection->value,
                'quantity' => $delta,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $movement->load('user');

            $batch->load([
                'product' => fn ($query) => $query->with('category')->withStockTotals(),
                'supplier',
            ]);

            return [
                'batch' => $batch,
                'movement' => $movement,
            ];
        });
    }

    /**
     * Dispense stock from the earliest-expiring available batches atomically.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, StockMovement>
     */
    public function stockOut(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId): array {
            $quantity = (int) $data['quantity'];
            $batches = Batch::query()
                ->where('product_id', $data['product_id'])
                ->availableForFefo()
                ->lockForUpdate()
                ->get();

            $availableQuantity = (int) $batches->sum('quantity_on_hand');

            if ($availableQuantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested quantity exceeds available non-expired stock.'],
                ]);
            }

            $remaining = $quantity;
            $movements = [];

            foreach ($batches as $batch) {
                if ($remaining === 0) {
                    break;
                }

                $quantityBefore = (int) $batch->quantity_on_hand;
                $deducted = min($quantityBefore, $remaining);
                $quantityAfter = $quantityBefore - $deducted;

                $batch->quantity_on_hand = $quantityAfter;
                $batch->save();

                $movement = StockMovement::create([
                    'batch_id' => $batch->id,
                    'user_id' => $userId,
                    'type' => StockMovementType::Out,
                    'reason' => $data['reason'] ?? StockMovementReason::Sale->value,
                    'quantity' => $deducted,
                    'quantity_before' => $quantityBefore,
                    'quantity_after' => $quantityAfter,
                    'reference' => $data['reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);

                $movement->setRelation('batch', $batch->load([
                    'product' => fn ($query) => $query->with('category')->withStockTotals(),
                    'supplier',
                ]));
                $movement->load('user');
                $movements[] = $movement;
                $remaining -= $deducted;
            }

            return $movements;
        });
    }

    /**
     * Receive stock into a new or matching existing batch inside a database transaction.
     *
     * @param  array<string, mixed>  $data
     * @return array{batch: Batch, movement: StockMovement}
     */
    public function stockIn(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId): array {
            $quantity = (int) $data['quantity'];
            $expiryDate = Carbon::parse($data['expiry_date'])->toDateString();
            $incomingSupplierId = isset($data['supplier_id']) ? (int) $data['supplier_id'] : null;
            $incomingUnitCost = $this->formatDecimal($data['unit_cost']);

            $batch = Batch::query()
                ->where('product_id', $data['product_id'])
                ->where('batch_number', $data['batch_number'])
                ->lockForUpdate()
                ->first();

            if ($batch !== null) {
                $this->assertBatchMatchesReceipt($batch, $expiryDate, $incomingSupplierId, $incomingUnitCost);

                $quantityBefore = (int) $batch->quantity_on_hand;
                $quantityAfter = $quantityBefore + $quantity;

                if ($batch->supplier_id === null && $incomingSupplierId !== null) {
                    $batch->supplier_id = $incomingSupplierId;
                }

                $batch->quantity_on_hand = $quantityAfter;
                $batch->save();
            } else {
                $quantityBefore = 0;
                $quantityAfter = $quantity;

                $batch = Batch::create([
                    'product_id' => $data['product_id'],
                    'supplier_id' => $incomingSupplierId,
                    'batch_number' => $data['batch_number'],
                    'expiry_date' => $expiryDate,
                    'quantity_on_hand' => $quantityAfter,
                    'unit_cost' => $incomingUnitCost,
                    'received_at' => isset($data['received_at'])
                        ? Carbon::parse($data['received_at'])->toDateString()
                        : now()->toDateString(),
                ]);
            }

            $movement = StockMovement::create([
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovementType::In,
                'quantity' => $quantity,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $movement->load('user');

            $batch->load([
                'product' => fn ($query) => $query->with('category')->withStockTotals(),
                'supplier',
            ]);

            return [
                'batch' => $batch,
                'movement' => $movement,
            ];
        });
    }

    /**
     * Dispose of a quantity from an expired batch with an attributed OUT movement.
     *
     * @param  array<string, mixed>  $data
     * @return array{batch: Batch, movement: StockMovement}
     */
    public function disposeExpired(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId): array {
            $batch = Batch::query()
                ->whereKey($data['batch_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $batch->expiry_date->lt(Carbon::today())) {
                throw ValidationException::withMessages([
                    'batch_id' => ['Only expired batches can be disposed of.'],
                ]);
            }

            $quantity = (int) $data['quantity'];
            $quantityBefore = (int) $batch->quantity_on_hand;

            if ($quantity > $quantityBefore) {
                throw ValidationException::withMessages([
                    'quantity' => ['The disposal quantity exceeds the stock remaining in this batch.'],
                ]);
            }

            $quantityAfter = $quantityBefore - $quantity;
            $batch->quantity_on_hand = $quantityAfter;
            $batch->save();

            $movement = StockMovement::create([
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovementType::Out,
                'reason' => StockMovementReason::Expiry->value,
                'quantity' => $quantity,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $movement->load('user');

            $batch->load([
                'product' => fn ($query) => $query->with('category')->withStockTotals(),
                'supplier',
            ]);

            return [
                'batch' => $batch,
                'movement' => $movement,
            ];
        });
    }

    private function assertBatchMatchesReceipt(
        Batch $batch,
        string $expiryDate,
        ?int $incomingSupplierId,
        string $incomingUnitCost,
    ): void {
        $errors = [];

        if ($batch->expiry_date->toDateString() !== $expiryDate) {
            $errors['expiry_date'][] = 'Expiry date does not match the existing batch for this product.';
        }

        if ($this->formatDecimal($batch->unit_cost) !== $incomingUnitCost) {
            $errors['unit_cost'][] = 'Unit cost does not match the existing batch for this product.';
        }

        if ($batch->supplier_id !== null && $incomingSupplierId !== null && (int) $batch->supplier_id !== $incomingSupplierId) {
            $errors['supplier_id'][] = 'Supplier does not match the existing batch for this product.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function formatDecimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
