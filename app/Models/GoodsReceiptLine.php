<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptLine extends Model
{
    protected $fillable = [
        'goods_receipt_id', 'purchase_order_line_id', 'item_id', 'uom_id', 'bin_id',
        'qty_received', 'qty_accepted', 'qty_rejected', 'lot_number', 'manufactured_on', 'expires_on',
    ];

    protected function casts(): array
    {
        return [
            'qty_received' => 'decimal:6',
            'qty_accepted' => 'decimal:6',
            'qty_rejected' => 'decimal:6',
            'manufactured_on' => 'date',
            'expires_on' => 'date',
        ];
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
