<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Batch extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'supplier_id',
        'batch_number',
        'expiry_date',
        'quantity_on_hand',
        'unit_cost',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'received_at' => 'date',
            'quantity_on_hand' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    /**
     * Store the received date without a time component for DATE columns.
     */
    public function setReceivedAtAttribute(mixed $value): void
    {
        $this->attributes['received_at'] = $value === null
            ? null
            : Carbon::parse($value)->toDateString();
    }

    /**
     * Product associated with this batch.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Supplier that delivered this batch, if recorded.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Immutable stock movement ledger entries for this batch.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Scope batches that still hold physical units.
     */
    public function scopeWithStock(Builder $query): void
    {
        $query->where('quantity_on_hand', '>', 0);
    }

    /**
     * Scope batches whose expiry date is today or in the future.
     */
    public function scopeNonExpired(Builder $query): void
    {
        $query->whereDate('expiry_date', '>=', now()->toDateString());
    }

    /**
     * Scope batches whose expiry date is strictly before today.
     */
    public function scopeExpired(Builder $query): void
    {
        $query->whereDate('expiry_date', '<', now()->toDateString());
    }

    /**
     * Scope positive-stock batches expiring from today through the inclusive cutoff.
     */
    public function scopeExpiringWithin(Builder $query, int $days): void
    {
        $cutoffDate = now()->startOfDay()->addDays($days)->toDateString();

        $query->withStock()
            ->nonExpired()
            ->whereDate('expiry_date', '<=', $cutoffDate);
    }

    /**
     * Scope sellable batches ordered by First Expired, First Out (FEFO).
     */
    public function scopeAvailableForFefo(Builder $query): void
    {
        $query->withStock()
            ->nonExpired()
            ->orderBy('expiry_date')
            ->orderBy('id');
    }
}
