<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotGenealogy extends Model
{
    protected $table = 'lot_genealogy';

    protected $fillable = [
        'parent_lot_id', 'child_lot_id', 'work_order_id', 'quantity',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:6'];
    }

    public function parentLot(): BelongsTo
    {
        return $this->belongsTo(Lot::class, 'parent_lot_id');
    }

    public function childLot(): BelongsTo
    {
        return $this->belongsTo(Lot::class, 'child_lot_id');
    }
}
