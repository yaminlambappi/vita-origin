<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustment extends Model
{
    protected $fillable = [
        'number', 'item_id', 'lot_id', 'warehouse_id', 'bin_id', 'stock_status', 'quantity_delta',
        'reason', 'status', 'requested_by', 'approved_by', 'approved_at', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'quantity_delta' => 'decimal:6',
            'approved_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
