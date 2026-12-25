<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    protected $fillable = [
        'number', 'item_id', 'lot_id', 'from_warehouse_id', 'to_warehouse_id', 'from_bin_id',
        'to_bin_id', 'stock_status', 'quantity', 'status', 'created_by', 'approved_by',
        'approved_at', 'dispatched_by', 'dispatched_at', 'received_by', 'received_at',
        'idempotency_key', 'notes', 'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'approved_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'received_at' => 'datetime',
            'transferred_at' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
