<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeComponent extends Model
{
    protected $fillable = [
        'recipe_version_id', 'item_id', 'uom_id', 'line_no', 'quantity',
        'scrap_percent', 'is_critical', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'scrap_percent' => 'decimal:4',
            'is_critical' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function recipeVersion(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id');
    }
}
