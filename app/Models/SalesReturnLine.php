<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnLine extends Model
{
    protected $fillable = [
        'sales_return_id', 'sales_order_line_id', 'item_id', 'lot_id',
        'uom_id', 'qty_returned', 'qty_restocked', 'qty_written_off',
        'unit_price', 'unit_cost_snapshot', 'line_total', 'condition',
    ];

    protected function casts(): array
    {
        return [
            'qty_returned' => 'decimal:6',
            'qty_restocked' => 'decimal:6',
            'qty_written_off' => 'decimal:6',
            'unit_price' => 'decimal:6',
            'unit_cost_snapshot' => 'decimal:4',
            'line_total' => 'decimal:2',
        ];
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }
}
