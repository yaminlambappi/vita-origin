<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'uuid', 'movement_type', 'item_id', 'lot_id', 'warehouse_id', 'bin_id', 'uom_id',
        'quantity', 'stock_status', 'reference_type', 'reference_id', 'reversed_movement_id',
        'created_by', 'idempotency_key', 'reason', 'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'occurred_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
