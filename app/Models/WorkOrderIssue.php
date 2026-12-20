<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderIssue extends Model
{
    protected $fillable = [
        'work_order_id', 'item_id', 'lot_id', 'warehouse_id', 'uom_id', 'quantity',
        'issued_by', 'issued_at', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'issued_at' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }
}
