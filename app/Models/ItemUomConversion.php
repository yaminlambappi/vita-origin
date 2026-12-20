<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemUomConversion extends Model
{
    protected $fillable = ['item_id', 'from_uom_id', 'to_uom_id', 'factor'];

    protected function casts(): array
    {
        return ['factor' => 'decimal:12'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
