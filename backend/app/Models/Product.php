<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'generic_name',
        'unit',
        'selling_price',
        'reorder_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Category this product belongs to.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * All batches for this product.
     */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /**
     * Non-expired batches with remaining stock ordered by FEFO.
     */
    public function availableBatches(): HasMany
    {
        return $this->batches()
            ->where('quantity_on_hand', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->orderBy('expiry_date')
            ->orderBy('id');
    }

    /**
     * All stock movements for this product retrieved through its batches.
     */
    public function stockMovements(): HasManyThrough
    {
        return $this->hasManyThrough(StockMovement::class, Batch::class);
    }

    /**
     * Scope query to active products only.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Scope query to include calculated physical, available, and expired stock totals from batches.
     */
    public function scopeWithStockTotals(Builder $query): void
    {
        foreach (self::stockSumDefinitions() as $alias => $constraint) {
            $query->withSum([$alias => $constraint], 'quantity_on_hand');
        }
    }

    /**
     * Scope products whose available stock is at or below their reorder level.
     */
    public function scopeLowStock(Builder $query): void
    {
        $stockTotals = self::query()->withStockTotals();

        $query->fromSub($stockTotals->toBase(), $this->getTable())
            ->whereRaw('COALESCE(available_stock, 0) <= reorder_level');
    }

    /**
     * Eagerly load calculated physical, available, and expired stock totals onto this product instance.
     */
    public function loadStockTotals(): self
    {
        foreach (self::stockSumDefinitions() as $alias => $constraint) {
            $this->loadSum([$alias => $constraint], 'quantity_on_hand');
        }

        return $this;
    }

    /**
     * Shared batch aggregate definitions for stock totals.
     *
     * @return array<string, callable(Builder): void>
     */
    private static function stockSumDefinitions(): array
    {
        return [
            'batches as physical_stock' => static fn (Builder $batchQuery): mixed => $batchQuery->withStock(),
            'batches as available_stock' => static fn (Builder $batchQuery): mixed => $batchQuery->withStock()->nonExpired(),
            'batches as expired_stock' => static fn (Builder $batchQuery): mixed => $batchQuery->withStock()->expired(),
        ];
    }
}
