<?php

namespace App\Models;

use App\Enums\StockMovementReason;
use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    /**
     * Movements are append-only audit records and never updated.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'batch_id',
        'user_id',
        'type',
        'reason',
        'quantity',
        'quantity_before',
        'quantity_after',
        'reference',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'reason' => StockMovementReason::class,
            'quantity' => 'integer',
            'quantity_before' => 'integer',
            'quantity_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Batch affected by this movement.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * User responsible for this movement, when recorded.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
