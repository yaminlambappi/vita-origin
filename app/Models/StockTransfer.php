<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    protected $fillable = [
        'number', 'item_id', 'lot_id', 'from_warehouse_id', 'to_warehouse_id', 'from_bin_id',
        'to_bin_id', 'stock_status', 'quantity', 'status', 'created_by', 'idempotency_key',
        'notes', 'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'transferred_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
