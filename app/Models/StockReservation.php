<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReservation extends Model
{
    protected $fillable = [
        'number', 'item_id', 'lot_id', 'warehouse_id', 'bin_id', 'stock_status', 'quantity',
        'status', 'reference_type', 'reference_id', 'created_by', 'idempotency_key', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'expires_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
