<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderLine extends Model
{
    protected $fillable = [
        'sales_order_id', 'item_id', 'uom_id', 'line_no', 'qty_ordered',
        'qty_reserved', 'qty_dispatched', 'unit_price',
    ];

    protected function casts(): array
    {
        return [
            'qty_ordered' => 'decimal:6',
            'qty_reserved' => 'decimal:6',
            'qty_dispatched' => 'decimal:6',
            'unit_price' => 'decimal:6',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
