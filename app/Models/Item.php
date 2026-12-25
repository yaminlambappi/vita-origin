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
        'sku', 'barcode', 'name', 'variant_name', 'item_type', 'category_id', 'service_id',
        'parent_item_id', 'product_family', 'volume_ml', 'packaging_type', 'units_per_carton',
        'units_per_case', 'retail_price', 'wholesale_price', 'distributor_price', 'cost_price',
        'tax_rate', 'min_order_qty', 'base_uom_id', 'track_lots', 'requires_inspection',
        'shelf_life_days', 'reorder_point', 'safety_stock', 'lead_time_days',
        'storage_conditions', 'is_active', 'is_sellable', 'website_visible', 'image_path',
        'description', 'is_purchasable', 'preferred_supplier_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'track_lots' => 'boolean',
            'requires_inspection' => 'boolean',
            'is_active' => 'boolean',
            'is_sellable' => 'boolean',
            'website_visible' => 'boolean',
            'is_purchasable' => 'boolean',
            'reorder_point' => 'decimal:6',
            'safety_stock' => 'decimal:6',
            'volume_ml' => 'decimal:2',
            'retail_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'distributor_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'tax_rate' => 'decimal:4',
            'min_order_qty' => 'decimal:6',
            'units_per_carton' => 'integer',
            'units_per_case' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function parentItem(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_item_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_item_id');
    }

    public function preferredSupplier(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'preferred_supplier_id');
    }

    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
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
