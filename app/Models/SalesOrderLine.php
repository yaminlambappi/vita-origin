<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderLine extends Model
{
    protected $fillable = [
        'sales_order_id', 'item_id', 'uom_id', 'line_no', 'item_name',
        'sku_snapshot', 'packaging_snapshot', 'qty_ordered', 'qty_reserved',
        'qty_dispatched', 'qty_delivered', 'qty_returned', 'unit_price',
        'unit_cost_snapshot', 'discount_amount', 'tax_rate', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'qty_ordered' => 'decimal:6',
            'qty_reserved' => 'decimal:6',
            'qty_dispatched' => 'decimal:6',
            'qty_delivered' => 'decimal:6',
            'qty_returned' => 'decimal:6',
            'unit_price' => 'decimal:6',
            'unit_cost_snapshot' => 'decimal:4',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:4',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
