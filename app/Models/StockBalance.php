<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBalance extends Model
{
    protected $fillable = [
        'item_id', 'lot_id', 'warehouse_id', 'bin_id', 'stock_status', 'on_hand', 'reserved',
    ];

    protected function casts(): array
    {
        return [
            'on_hand' => 'decimal:6',
            'reserved' => 'decimal:6',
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

    public function available(): string
    {
        return bcsub((string) $this->on_hand, (string) $this->reserved, 6);
    }
}
