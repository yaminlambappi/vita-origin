<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderLine extends Model
{
    protected $fillable = [
        'purchase_order_id', 'item_id', 'uom_id', 'line_no', 'qty_ordered', 'qty_received',
        'unit_price', 'tax_rate', 'description',
    ];

    protected function casts(): array
    {
        return [
            'qty_ordered' => 'decimal:6',
            'qty_received' => 'decimal:6',
            'unit_price' => 'decimal:6',
            'tax_rate' => 'decimal:4',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id');
    }

    public function qtyRemaining(): string
    {
        return bcsub((string) $this->qty_ordered, (string) $this->qty_received, 6);
    }
}
