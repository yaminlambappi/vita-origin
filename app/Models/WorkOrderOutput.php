<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderOutput extends Model
{
    protected $fillable = [
        'work_order_id', 'item_id', 'lot_id', 'warehouse_id', 'uom_id', 'good_qty',
        'reject_qty', 'stock_status', 'recorded_by', 'recorded_at', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'good_qty' => 'decimal:6',
            'reject_qty' => 'decimal:6',
            'recorded_at' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }
}
