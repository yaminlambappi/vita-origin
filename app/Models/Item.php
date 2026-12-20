<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sku', 'name', 'item_type', 'product_family', 'base_uom_id', 'track_lots',
        'requires_inspection', 'shelf_life_days', 'reorder_point', 'safety_stock',
        'lead_time_days', 'storage_conditions', 'is_active', 'is_sellable', 'is_purchasable', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'track_lots' => 'boolean',
            'requires_inspection' => 'boolean',
            'is_active' => 'boolean',
            'is_sellable' => 'boolean',
            'is_purchasable' => 'boolean',
            'reorder_point' => 'decimal:6',
            'safety_stock' => 'decimal:6',
        ];
    }

    public function baseUom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'base_uom_id');
    }

    public function conversions(): HasMany
    {
        return $this->hasMany(ItemUomConversion::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }
}
